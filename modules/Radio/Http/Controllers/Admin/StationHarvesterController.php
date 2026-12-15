<?php

namespace Modules\Radio\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Radio\Models\RadioHarvesterLog;
use Modules\Radio\Models\RadioMetadataCache;
use Modules\Radio\Models\RadioSongHistory;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Services\StationSearchService;

class StationHarvesterController extends Controller
{
    public function __construct(
        protected StationSearchService $stationSearchService,
    ) {}

    /**
     * Display plugins page.
     */
    public function plugins(): Response
    {
        $lastRunStr = Setting::get('auto_harvester_last_run_at');
        $lastRun = $lastRunStr ? Carbon::parse($lastRunStr) : null;
        $cronStatus = 'never';
        if ($lastRun) {
            $cronStatus = ($lastRun->diffInMinutes(now()) <= 10) ? 'healthy' : 'warning';
        }

        $scopeIds = $this->harvesterScopeIds();

        return Inertia::render('radio/Plugins', [
            'autoProbeSettings' => [
                'enabled' => filter_var(Setting::get('auto_probe_plugin_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
                'interval' => Setting::get('auto_probe_interval', '2m'),
                'scope_ids' => $scopeIds,
                'scope_stations' => $scopeIds === [] ? [] : $this->harvesterScopeStations($scopeIds),
                'last_run_at' => $lastRun?->toIso8601String(),
                'cron_status' => $cronStatus,
            ],
        ]);
    }

    /**
     * Search published stations for the harvester scope tag box.
     */
    public function searchHarvesterStations(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $exclude = array_filter(array_map('intval', $request->query('exclude', [])));

        $query = RadioStation::query()
            ->where('status', 'published')
            ->select('id', 'name', 'slug', 'logo_url');

        if ($search !== '') {
            $this->stationSearchService->applyToQuery(
                $query,
                $search,
                includeDescription: false,
                limit: 8,
            );
        }

        $query->orderBy('name');

        if ($exclude !== []) {
            $query->whereNotIn('id', $exclude);
        }

        $stations = $query->limit(8)->get()->map(fn (RadioStation $station): array => [
            'id' => $station->id,
            'name' => $station->name,
            'slug' => $station->slug,
            'logo_url' => $station->logo_url,
        ])->all();

        return response()->json(['stations' => $stations]);
    }

    /**
     * Toggle a plugin status.
     */
    public function togglePlugin(Request $request): RedirectResponse
    {
        $request->validate([
            'plugin' => 'required|string|in:lyrics,top_chart,auto_probe,reward,ptcg,xpet',
            'enabled' => 'required|boolean',
        ]);

        $plugin = $request->input('plugin');
        $enabled = $request->boolean('enabled');

        $settingKey = $plugin === 'xpet' ? 'xpet_enabled' : $plugin.'_plugin_enabled';
        Setting::set($settingKey, $enabled ? 'true' : 'false');

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $enabled ? __('Plugin enabled successfully.') : __('Plugin disabled successfully.'),
        ]);

        return redirect()->back();
    }

    /**
     * Update Metadata Harvester plugin settings.
     */
    public function updateHarvesterSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'interval' => 'required|string|in:1m,2m,5m',
            'scope_ids' => ['array', 'max:200'],
            'scope_ids.*' => ['integer'],
        ]);

        Setting::set('auto_probe_interval', $validated['interval']);
        Setting::set('auto_probe_scope_ids', (string) json_encode(array_values(array_unique($validated['scope_ids'] ?? []))));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Metadata Harvester settings updated successfully.'),
        ]);

        return redirect()->back();
    }

    /**
     * Parse saved harvester station scope ids.
     *
     * @return list<int>
     */
    protected function harvesterScopeIds(): array
    {
        $raw = Setting::get('auto_probe_scope_ids', '[]');
        $ids = json_decode((string) $raw, true);

        if (! is_array($ids)) {
            return [];
        }

        $ints = array_filter($ids, 'is_int');

        return array_values(array_unique($ints));
    }

    /**
     * Resolve station display data for saved harvester scope ids.
     *
     * @param  list<int>  $scopeIds
     * @return list<array{id: int, name: string, slug: string, logo_url: string|null}>
     */
    protected function harvesterScopeStations(array $scopeIds): array
    {
        $stations = RadioStation::query()
            ->whereIn('id', $scopeIds)
            ->select('id', 'name', 'slug', 'logo_url')
            ->orderBy('name')
            ->get();

        $result = [];
        foreach ($stations as $station) {
            $result[] = [
                'id' => $station->id,
                'name' => $station->name,
                'slug' => $station->slug,
                'logo_url' => $station->logo_url,
            ];
        }

        return $result;
    }

    /**
     * Manually trigger Metadata Harvester execution.
     */
    public function triggerManualHarvest(): RedirectResponse
    {
        Artisan::call('radio:harvest-metadata', ['--force' => true]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Metadata Harvester triggered successfully for all published stations.'),
        ]);

        return redirect()->back();
    }

    /**
     * Get real-time report data for Metadata Harvester.
     */
    public function harvesterReport(Request $request): JsonResponse
    {
        $scopeIds = $this->harvesterScopeIds();

        $totalProbeLogs = RadioHarvesterLog::count();
        // Header total is recomputed after the per-station loop as the sum of
        // per-station counts, so it matches the rows shown instead of flipping
        // between log count and song-history count depending on table state.
        $totalHarvests = 0;

        $uniqueTracks = DB::query()
            ->fromSub(
                RadioSongHistory::query()->select('title', 'artist')->distinct(),
                'distinct_tracks',
            )
            ->count();

        $lastRunStr = Setting::get('auto_harvester_last_run_at');
        $lastRun = $lastRunStr ? Carbon::parse($lastRunStr) : null;
        $cronStatus = 'never';
        if ($lastRun) {
            $cronStatus = ($lastRun->diffInMinutes(now()) <= 10) ? 'healthy' : 'warning';
        }

        $stationsQuery = RadioStation::query()
            ->where('status', 'published')
            ->select('id', 'name', 'slug', 'logo_url', 'health_status', 'last_metadata_sync')
            ->orderBy('name')
            ->get();

        $stationHarvestCounts = RadioHarvesterLog::query()
            ->select('station_id', DB::raw('count(*) as aggregate'))
            ->groupBy('station_id')
            ->pluck('aggregate', 'station_id');

        // Per-station fallback: a station only reports its song-history count
        // when it has NO harvester logs of its own yet. The previous global
        // `isEmpty()` check meant the very first probe log on any single station
        // flipped every station's count from song history to log count.
        $stationSongCounts = RadioSongHistory::query()
            ->select('station_id', DB::raw('count(*) as aggregate'))
            ->groupBy('station_id')
            ->pluck('aggregate', 'station_id');

        $caches = RadioMetadataCache::query()
            ->whereIn('station_id', $stationsQuery->pluck('id'))
            ->get()
            ->keyBy('station_id');

        $stationDetails = [];
        $totalHarvests = 0;
        foreach ($stationsQuery as $station) {
            $cache = $caches->get($station->id);
            $isInScope = in_array($station->id, $scopeIds, true);

            $harvestCount = $stationHarvestCounts[$station->id] ?? null;
            $stationHarvests = $harvestCount !== null
                ? (int) $harvestCount
                : (int) ($stationSongCounts[$station->id] ?? 0);
            $totalHarvests += $stationHarvests;

            $stationDetails[] = [
                'id' => $station->id,
                'name' => $station->name,
                'slug' => $station->slug,
                'logo_url' => $station->logo_url,
                'health_status' => $station->health_status,
                'last_metadata_sync' => $station->last_metadata_sync?->toIso8601String(),
                'is_in_scope' => $isInScope,
                'total_harvests' => $stationHarvests,
                'current_song' => [
                    'title' => $cache->title ?? '—',
                    'artist' => $cache->artist ?? '—',
                    'listeners' => (int) ($cache->listeners ?? 0),
                    'artwork_url' => $cache?->artwork_url,
                    'updated_at' => $cache?->updated_at?->toIso8601String(),
                ],
            ];
        }

        $search = trim((string) $request->query('search', ''));
        $stationIdFilter = $request->query('station_id') ? (int) $request->query('station_id') : null;

        if ($totalProbeLogs > 0) {
            $logQuery = RadioHarvesterLog::query()
                ->with(['station:id,name,slug,logo_url'])
                ->latest('created_at');

            if ($stationIdFilter) {
                $logQuery->where('station_id', $stationIdFilter);
            }

            if ($search !== '') {
                $escaped = addcslashes($search, '%_\\');
                $logQuery->where(function ($q) use ($escaped) {
                    $q->where('title', 'like', "%{$escaped}%")
                        ->orWhere('artist', 'like', "%{$escaped}%")
                        ->orWhere('message', 'like', "%{$escaped}%");
                });
            }

            $paginated = $logQuery->paginate(25);
            $paginated->getCollection()->transform(function (RadioHarvesterLog $log): array {
                return [
                    'id' => $log->id,
                    'status' => $log->status,
                    'message' => $log->message,
                    'title' => $log->title ?? '—',
                    'artist' => $log->artist ?? '—',
                    'listeners_count' => $log->listeners,
                    'response_ms' => $log->response_ms,
                    'played_at' => $log->created_at?->toIso8601String(),
                    'created_at' => $log->created_at?->toIso8601String(),
                    'station' => $log->station,
                ];
            });

            $recentLogs = $paginated;
        } else {
            $historyQuery = RadioSongHistory::query()
                ->with(['station:id,name,slug,logo_url'])
                ->latest('played_at');

            if ($stationIdFilter) {
                $historyQuery->where('station_id', $stationIdFilter);
            }

            if ($search !== '') {
                $escaped = addcslashes($search, '%_\\');
                $historyQuery->where(function ($q) use ($escaped) {
                    $q->where('title', 'like', "%{$escaped}%")
                        ->orWhere('artist', 'like', "%{$escaped}%")
                        ->orWhere('album', 'like', "%{$escaped}%");
                });
            }

            $recentLogs = $historyQuery->paginate(25);
        }

        return response()->json([
            'overview' => [
                'total_harvests' => $totalHarvests,
                'unique_tracks' => $uniqueTracks,
                'monitored_stations_count' => count($scopeIds),
                'total_published_stations' => $stationsQuery->count(),
                'last_run_at' => $lastRun?->toIso8601String(),
                'cron_status' => $cronStatus,
            ],
            'stations' => $stationDetails,
            'recent_logs' => $recentLogs,
        ]);
    }
}
