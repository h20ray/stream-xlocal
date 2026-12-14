<?php

namespace Modules\Radio\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Radio\Actions\RefreshMetadataAction;
use Modules\Radio\Http\Resources\StationResource;
use Modules\Radio\Jobs\FetchStationMetadataJob;
use Modules\Radio\Models\RadioMetadataCache;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Models\RadioStationHealthLog;
use Modules\Radio\Services\HealthService;
use Modules\Radio\Services\MetadataService;
use Modules\Radio\Services\StationSearchService;

class StationMonitoringController extends Controller
{
    public function __construct(
        protected HealthService $healthService,
        protected MetadataService $metadataService,
        protected StationSearchService $stationSearchService,
    ) {}

    public function index(Request $request): Response
    {
        return $this->monitoring($request);
    }

    public function monitoring(Request $request): Response
    {
        // Sync metadata on first load (skip during tests — they seed their own data)
        if (! app()->environment('testing') && ! $request->has('page')) {
            if (Cache::add('radio:monitoring:sync_dispatched', true, 60)) {
                $stations = RadioStation::where('status', 'published')->get();
                foreach ($stations as $station) {
                    FetchStationMetadataJob::dispatch($station);
                }
            }
        }

        $query = RadioStation::with('metadataCache');

        if ($request->filled('search')) {
            $this->stationSearchService->applyToQuery(
                $query,
                (string) $request->input('search'),
                includeDescription: false,
            );
        }

        if ($request->filled('health')) {
            $query->where('health_status', $request->input('health'));
        }

        $stations = $query->latest('id')->paginate(25)->withQueryString();

        // Aggregate statistics for dashboard widgets
        $latestLogs = RadioStationHealthLog::select('health_score')
            ->orderBy('id', 'desc')
            ->limit(100)
            ->pluck('health_score');
        $averageHealthScore = $latestLogs->isNotEmpty() ? (int) $latestLogs->average() : 100;

        $stats = [
            'total_listeners' => (int) RadioMetadataCache::sum('listeners'),
            'healthy_count' => (int) RadioStation::where('health_status', 'healthy')->count(),
            'warning_count' => (int) RadioStation::where('health_status', 'warning')->count(),
            'offline_count' => (int) RadioStation::where('health_status', 'offline')->count(),
            'average_health_score' => $averageHealthScore,
        ];

        return Inertia::render('radio/Monitoring', [
            'stations' => StationResource::collection($stations),
            'filters' => $request->only(['search', 'health']),
            'stats' => $stats,
        ]);
    }

    /**
     * Force immediate metadata sync.
     */
    public function refreshMetadata(int $id, RefreshMetadataAction $action): RedirectResponse
    {
        $station = RadioStation::findOrFail($id);
        $result = $action->handle($station);

        if ($result !== null) {
            Inertia::flash('toast', ['type' => 'success', 'message' => __('Metadata refreshed successfully.')]);
        } else {
            Inertia::flash('toast', ['type' => 'warning', 'message' => __('Failed to fetch metadata for this station.')]);
        }

        return redirect()->back();
    }

    /**
     * Trigger manual health check.
     */
    public function triggerHealthCheck(int $id): RedirectResponse
    {
        $station = RadioStation::findOrFail($id);
        $this->healthService->check($station);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Health check executed successfully.')]);

        return redirect()->back();
    }

    /**
     * Sync metadata for published stations and redirect back to monitoring.
     */
    public function syncMonitoring(): RedirectResponse
    {
        $count = 0;
        RadioStation::where('status', 'published')->chunk(25, function ($stations) use (&$count) {
            foreach ($stations as $station) {
                $this->metadataService->sync($station);
                $count++;
            }
        });

        return redirect()->route('admin.radio.monitoring')
            ->with('success', 'Metadata synced for '.$count.' stations.');
    }

    /**
     * Batch metadata for monitoring dashboard — returns fresh data for given station IDs.
     */
    public function batchMetadata(Request $request): JsonResponse
    {
        $ids = array_filter(explode(',', $request->input('ids', '')));
        $stations = RadioStation::whereIn('id', $ids)->with('metadataCache')->get();

        $data = $stations->mapWithKeys(function ($station) {
            $cache = Cache::get("radio:{$station->id}:metadata");
            $dbCache = $station->metadataCache;

            return [$station->id => [
                'title' => $dbCache?->title,
                'artist' => $dbCache?->artist,
                'listeners' => $dbCache?->listeners ?? 0,
                'artwork_url' => $dbCache?->artwork_url,
                // Timing lives only in the fast cache (no DB columns for it)
                'played_at' => $cache['played_at'] ?? null,
                'duration' => $cache['duration'] ?? null,
                'health' => $station->health_status,
            ]];
        });

        return response()->json($data);
    }

    /**
     * Get health logs for a station.
     */
    public function healthLogs(int $id): JsonResponse
    {
        $station = RadioStation::findOrFail($id);
        $logs = $station->healthLogs()->latest('id')->limit(30)->get();

        return response()->json($logs);
    }
}
