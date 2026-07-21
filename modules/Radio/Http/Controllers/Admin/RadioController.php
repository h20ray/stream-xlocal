<?php

namespace Modules\Radio\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Radio\Actions\CreateStationAction;
use Modules\Radio\Actions\DeleteStationAction;
use Modules\Radio\Actions\DiscoverStationAction;
use Modules\Radio\Actions\RefreshMetadataAction;
use Modules\Radio\Actions\UpdateStationAction;
use Modules\Radio\Actions\ValidateStationAction;
use Modules\Radio\Contracts\ProviderContract;
use Modules\Radio\Http\Requests\Admin\CreateStationRequest;
use Modules\Radio\Http\Requests\Admin\DiscoverRequest;
use Modules\Radio\Http\Requests\Admin\QuickEditStationRequest;
use Modules\Radio\Http\Requests\Admin\UpdateStationRequest;
use Modules\Radio\Http\Requests\Admin\ValidateRequest;
use Modules\Radio\Http\Resources\CategoryResource;
use Modules\Radio\Http\Resources\CollectionResource;
use Modules\Radio\Http\Resources\SongHistoryResource;
use Modules\Radio\Http\Resources\StationResource;
use Modules\Radio\Jobs\FetchStationMetadataJob;
use Modules\Radio\Models\RadioCategory;
use Modules\Radio\Models\RadioCollection;
use Modules\Radio\Models\RadioGenre;
use Modules\Radio\Models\RadioMetadataCache;
use Modules\Radio\Models\RadioSongHistory;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Models\RadioStationAnalytics;
use Modules\Radio\Models\RadioStationHealthLog;
use Modules\Radio\Services\HealthService;
use Modules\Radio\Services\MetadataService;
use Modules\Radio\Services\StationService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RadioController extends Controller
{
    public function __construct(
        protected StationService $stationService,
        protected HealthService $healthService,
        protected ProviderContract $provider,
        protected MetadataService $metadataService,
    ) {}

    /**
     * Display a listing of radio stations.
     */
    public function index(Request $request): Response
    {
        $query = RadioStation::with(['category', 'metadataCache', 'collections']);

        if ($request->filled('search')) {
            // Escape LIKE wildcards so user input is matched literally
            $search = str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('genre', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->input('category_id'));
        }

        $stations = $query->latest('id')->paginate(10)->withQueryString();
        $categories = RadioCategory::orderBy('name')->get();

        return Inertia::render('radio/Stations', [
            'stations' => StationResource::collection($stations),
            'categories' => CategoryResource::collection($categories),
            'filters' => $request->only(['search', 'category_id']),
        ]);
    }

    /**
     * Show the create wizard page.
     */
    public function create(): Response
    {
        $categories = RadioCategory::orderBy('name')->get();
        $collections = RadioCollection::orderBy('name')->get();

        return Inertia::render('radio/CreateWizard', [
            'categories' => CategoryResource::collection($categories),
            'genres' => $this->genreList(),
            'collections' => CollectionResource::collection($collections),
        ]);
    }

    /**
     * Show the edit page for a specific radio station.
     */
    public function edit(int $id): Response
    {
        $station = RadioStation::with(['category', 'metadataCache', 'collections', 'promotions', 'activePromotions', 'routeAlias'])->findOrFail($id);
        $categories = RadioCategory::orderBy('name')->get();
        $collections = RadioCollection::orderBy('name')->get();

        return Inertia::render('radio/Edit', [
            'station' => new StationResource($station),
            'categories' => CategoryResource::collection($categories),
            'genres' => $this->genreList(),
            'collections' => CollectionResource::collection($collections),
        ]);
    }

    /**
     * Store a newly created radio station.
     */
    public function store(CreateStationRequest $request, CreateStationAction $action): RedirectResponse
    {
        $validated = $request->validated();

        // Handle logo upload
        if ($request->hasFile('logo')) {
            $path = $request->file('logo')->store('radio/logos', 'public');
            $validated['logo_url'] = Storage::url($path);
        }

        // Handle banner upload
        if ($request->hasFile('banner')) {
            $path = $request->file('banner')->store('radio/banners', 'public');
            $validated['banner_url'] = Storage::url($path);
        }

        // Handle cover / default artwork upload
        if ($request->hasFile('cover')) {
            $path = $request->file('cover')->store('radio/covers', 'public');
            $validated['cover_url'] = Storage::url($path);
            if (! isset($validated['settings_json'])) {
                $validated['settings_json'] = [];
            }
            $validated['settings_json']['default_artwork_url'] = Storage::url($path);
        }

        // Handle PWA icon upload
        if ($request->hasFile('pwa_icon')) {
            $path = $request->file('pwa_icon')->store('radio/pwa_icons', 'public');
            if (! isset($validated['settings_json'])) {
                $validated['settings_json'] = [];
            }
            $validated['settings_json']['pwa_icon_url'] = Storage::url($path);
        }

        // Ensure defaults for booleans
        $booleans = ['supports_metadata', 'supports_history', 'supports_listeners', 'supports_artwork', 'supports_requests'];
        foreach ($booleans as $field) {
            $validated[$field] = $request->boolean($field);
        }

        $action->handle($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Station created successfully.')]);

        return to_route('admin.radio.stations.index');
    }

    /**
     * Update the specified radio station.
     */
    public function update(UpdateStationRequest $request, int $id, UpdateStationAction $action): RedirectResponse
    {
        $station = RadioStation::findOrFail($id);
        $validated = $request->validated();

        // Handle logo upload / removal
        if ($request->hasFile('logo')) {
            $this->deleteFile($station->logo_url);
            $path = $request->file('logo')->store('radio/logos', 'public');
            $validated['logo_url'] = Storage::url($path);
        } elseif ($request->boolean('remove_logo')) {
            $this->deleteFile($station->logo_url);
            $validated['logo_url'] = null;
        }

        // Handle banner upload / removal
        if ($request->hasFile('banner')) {
            $this->deleteFile($station->banner_url);
            $path = $request->file('banner')->store('radio/banners', 'public');
            $validated['banner_url'] = Storage::url($path);
        } elseif ($request->boolean('remove_banner')) {
            $this->deleteFile($station->banner_url);
            $validated['banner_url'] = null;
        }

        // Handle cover / default artwork upload / removal
        if ($request->hasFile('cover')) {
            $this->deleteFile($station->cover_url);
            $path = $request->file('cover')->store('radio/covers', 'public');
            $validated['cover_url'] = Storage::url($path);
            if (! isset($validated['settings_json'])) {
                $validated['settings_json'] = $station->settings_json ?? [];
            }
            $validated['settings_json']['default_artwork_url'] = Storage::url($path);
        } elseif ($request->boolean('remove_cover')) {
            $this->deleteFile($station->cover_url);
            $validated['cover_url'] = null;
            if (! isset($validated['settings_json'])) {
                $validated['settings_json'] = $station->settings_json ?? [];
            }
            $validated['settings_json']['default_artwork_url'] = null;
        }

        // Handle PWA icon upload / removal
        if ($request->hasFile('pwa_icon')) {
            $this->deleteFile($station->settings_json['pwa_icon_url'] ?? null);
            $path = $request->file('pwa_icon')->store('radio/pwa_icons', 'public');
            if (! isset($validated['settings_json'])) {
                $validated['settings_json'] = $station->settings_json ?? [];
            }
            $validated['settings_json']['pwa_icon_url'] = Storage::url($path);
        } elseif ($request->boolean('remove_pwa_icon')) {
            $this->deleteFile($station->settings_json['pwa_icon_url'] ?? null);
            if (! isset($validated['settings_json'])) {
                $validated['settings_json'] = $station->settings_json ?? [];
            }
            $validated['settings_json']['pwa_icon_url'] = null;
        }

        // Ensure defaults for booleans
        $booleans = ['supports_metadata', 'supports_history', 'supports_listeners', 'supports_artwork', 'supports_requests'];
        foreach ($booleans as $field) {
            $validated[$field] = $request->boolean($field);
        }

        $action->handle($station, $validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Station updated successfully.')]);

        return redirect()->back();
    }

    /**
     * Quick edit basic fields of the station.
     */
    public function quickUpdate(QuickEditStationRequest $request, int $id, UpdateStationAction $action): RedirectResponse
    {
        $station = RadioStation::findOrFail($id);
        $action->handle($station, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Station updated successfully.')]);

        return redirect()->back();
    }

    /**
     * Duplicate an existing station.
     */
    public function duplicate(int $id): RedirectResponse
    {
        $station = RadioStation::findOrFail($id);
        $duplicate = $this->stationService->duplicate($station);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Station duplicated successfully as draft: :name', ['name' => $duplicate->name]),
        ]);

        return to_route('admin.radio.stations.index');
    }

    /**
     * Remove the specified radio station from storage.
     */
    public function destroy(int $id, DeleteStationAction $action): RedirectResponse
    {
        Gate::authorize('radio.delete');

        $station = RadioStation::findOrFail($id);
        $this->deleteFile($station->logo_url);
        $this->deleteFile($station->banner_url);

        $action->handle($station);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Station deleted successfully.')]);

        return redirect()->back();
    }

    /**
     * Display a listing of categories.
     */
    public function indexCategories(): Response
    {
        $categories = RadioCategory::orderBy('name')->paginate(10);

        return Inertia::render('radio/Categories', [
            'categories' => CategoryResource::collection($categories),
        ]);
    }

    /**
     * Store a new category.
     */
    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $validated['slug'] = Str::slug($validated['name']);

        // Handle unique slug
        $original = $validated['slug'];
        $count = 1;
        while (RadioCategory::where('slug', $validated['slug'])->exists()) {
            $validated['slug'] = $original.'-'.$count++;
        }

        RadioCategory::create($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Category created successfully.')]);

        return redirect()->back();
    }

    /**
     * Update category.
     */
    public function updateCategory(Request $request, int $id): RedirectResponse
    {
        $category = RadioCategory::findOrFail($id);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $validated['slug'] = Str::slug($validated['name']);

        // Handle unique slug
        $original = $validated['slug'];
        $count = 1;
        while (RadioCategory::where('slug', $validated['slug'])->where('id', '!=', $id)->exists()) {
            $validated['slug'] = $original.'-'.$count++;
        }

        $category->update($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Category updated successfully.')]);

        return redirect()->back();
    }

    /**
     * Delete category.
     */
    public function destroyCategory(int $id): RedirectResponse
    {
        Gate::authorize('radio.delete');

        $category = RadioCategory::findOrFail($id);
        $category->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Category deleted successfully.')]);

        return redirect()->back();
    }

    /**
     * Trigger background automatic station discovery.
     */
    public function discover(DiscoverRequest $request, DiscoverStationAction $action): JsonResponse
    {
        $token = $action->handle($request->input('url'), $request->input('provider'));

        return response()->json(['token' => $token, 'status' => 'pending']);
    }

    /**
     * Check discovery background status.
     */
    public function checkDiscoveryStatus(string $token): JsonResponse
    {
        $state = Cache::get("radio:discovery:{$token}");
        if (! $state) {
            return response()->json(['status' => 'failed', 'error' => 'Discovery session expired or not found.'], 404);
        }

        return response()->json($state);
    }

    /**
     * Trigger background URL validation.
     */
    public function validateStation(ValidateRequest $request, ValidateStationAction $action): JsonResponse
    {
        $token = $action->handle($request->input('url'), $request->input('provider'));

        return response()->json(['token' => $token, 'status' => 'pending']);
    }

    /**
     * Check validation background status.
     */
    public function checkValidationStatus(string $token): JsonResponse
    {
        $state = Cache::get("radio:validation:{$token}");
        if (! $state) {
            return response()->json(['status' => 'failed', 'error' => 'Validation session expired or not found.'], 404);
        }

        return response()->json($state);
    }

    /**
     * Force immediate metadata sync.
     */
    public function refreshMetadata(int $id, RefreshMetadataAction $action): RedirectResponse
    {
        $station = RadioStation::findOrFail($id);
        $action->handle($station);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Metadata refreshed successfully.')]);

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
            $search = $request->input('search');
            $query->where('name', 'like', "%{$search}%");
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
     * Get list of requestable songs from AzuraCast.
     */
    public function requestableSongs(int $id): JsonResponse
    {
        $station = RadioStation::findOrFail($id);
        if (! $station->supports_requests || ! $station->api_base_url || ! $station->station_identifier) {
            return response()->json([]);
        }

        $songs = $this->provider->fetchRequestableSongs($station->api_base_url, $station->station_identifier);

        return response()->json($songs);
    }

    /**
     * Submit a song request.
     */
    public function submitRequest(Request $request, int $id): JsonResponse
    {
        $station = RadioStation::findOrFail($id);
        $requestId = $request->input('request_id');

        if (! $station->supports_requests || ! $station->api_base_url || ! $station->station_identifier || ! $requestId) {
            return response()->json(['success' => false, 'error' => 'Requests are disabled or parameters are invalid.'], 400);
        }

        $success = $this->provider->submitSongRequest(
            $station->api_base_url,
            $station->station_identifier,
            $requestId
        );

        return response()->json(['success' => $success]);
    }

    /**
     * Get song play history logs for a station.
     */
    public function songHistory(int $id): JsonResponse
    {
        $station = RadioStation::findOrFail($id);
        $history = $station->songHistory()->latest('played_at')->take(50)->get();

        return response()->json(SongHistoryResource::collection($history));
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

    /**
     * Display Radio Settings.
     */
    public function settings(): Response
    {
        return Inertia::render('radio/Settings', [
            'settings' => [
                'radio_cache_ttl' => (int) Setting::get('radio_cache_ttl', config('radio.cache_ttl')),
                'radio_health_interval' => (int) Setting::get('radio_health_interval', config('radio.health_interval')),
                'radio_metadata_interval' => (int) Setting::get('radio_metadata_interval', config('radio.metadata_interval')),
                'radio_request_timeout' => (int) Setting::get('radio_request_timeout', config('radio.request_timeout')),
                'radio_retry_count' => (int) Setting::get('radio_retry_count', config('radio.retry_count')),
                'radio_seo_default_title' => Setting::get('radio_seo_default_title', 'Radio Platform'),
                'radio_seo_default_description' => Setting::get('radio_seo_default_description', 'Listen to live radio stations'),
                'radio_seo_default_og_image' => Setting::get('radio_seo_default_og_image', ''),
                'radio_seo_meta_keywords' => Setting::get('radio_seo_meta_keywords', 'radio, streaming, live'),
                'genius_api_token' => Setting::get('genius_api_token', ''),
            ],
        ]);
    }

    /**
     * Update Settings.
     */
    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'radio_cache_ttl' => ['required', 'integer', 'min:1'],
            'radio_health_interval' => ['required', 'integer', 'min:5'],
            'radio_metadata_interval' => ['required', 'integer', 'min:1'],
            'radio_request_timeout' => ['required', 'integer', 'min:1'],
            'radio_retry_count' => ['required', 'integer', 'min:0'],
            'radio_seo_default_title' => ['nullable', 'string', 'max:255'],
            'radio_seo_default_description' => ['nullable', 'string', 'max:500'],
            'radio_seo_default_og_image' => ['nullable', 'string', 'max:2048'],
            'radio_seo_meta_keywords' => ['nullable', 'string', 'max:500'],
            'genius_api_token' => ['nullable', 'string', 'max:255'],
        ]);

        foreach ($validated as $key => $value) {
            Setting::set($key, $value ?? '');
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Radio Settings updated successfully.')]);

        return redirect()->back();
    }

    /**
     * SSE Event Stream endpoint.
     */
    public function stream(int $id): StreamedResponse
    {
        return new StreamedResponse(function () use ($id) {
            set_time_limit(0);
            ignore_user_abort(true);

            // Send initial comment to establish connection
            echo ":ok\n\n";
            if (ob_get_level() > 0) {
                ob_flush();
            }
            flush();

            $lastUpdate = null;
            $maxIterations = 300; // 5 minutes max at 1s intervals
            $iterations = 0;

            while (true) {
                if (connection_aborted() || $iterations++ >= $maxIterations) {
                    break;
                }

                // Check cache first for rapid read
                $data = Cache::get("radio:{$id}:metadata");

                if (! $data) {
                    // Fall back to database cache if cache key expired but exists in DB
                    $dbCache = RadioMetadataCache::find($id);
                    $station = RadioStation::find($id);

                    if ($dbCache && $station) {
                        $data = [
                            'song' => $dbCache->title ?? 'Unknown',
                            'artist' => $dbCache->artist ?? 'Unknown',
                            'listeners' => $dbCache->listeners,
                            'artwork_url' => $dbCache->artwork_url,
                            'health' => $station->health_status,
                            'updated_at' => $dbCache->updated_at?->toIso8601String() ?? now()->toIso8601String(),
                            'played_at' => null,
                            'duration' => null,
                        ];
                        // Restore fast cache
                        Cache::put("radio:{$id}:metadata", $data, config('radio.cache_ttl', 5));
                    }
                }

                if (! $data) {
                    // Station not found in cache or DB — emit an offline heartbeat
                    echo ": station {$id} offline\n\n";
                    if (ob_get_level() > 0) {
                        ob_flush();
                    }
                    flush();
                    sleep(5); // Slow down when offline

                    continue;
                }

                if ($lastUpdate === null || $data['updated_at'] !== $lastUpdate) {
                    echo 'data: '.json_encode($data)."\n\n";
                    if (ob_get_level() > 0) {
                        ob_flush();
                    }
                    flush();
                    $lastUpdate = $data['updated_at'];
                }

                sleep(1);
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    public function analytics(): Response
    {
        $topSongs = RadioSongHistory::select('title', 'artist', DB::raw('count(*) as play_count'))
            ->groupBy('title', 'artist')
            ->orderBy('play_count', 'desc')
            ->limit(10)
            ->get();

        $topArtists = RadioSongHistory::select('artist', DB::raw('count(*) as play_count'))
            ->groupBy('artist')
            ->orderBy('play_count', 'desc')
            ->limit(10)
            ->get();

        // Fetch aggregated listener trends for the last 24 hours
        $listenersTrend = RadioStationAnalytics::select('recorded_at', 'listeners_count')
            ->where('recorded_at', '>=', now()->subHours(24))
            ->orderBy('recorded_at', 'asc')
            ->get()
            ->map(fn ($item) => [
                'time' => $item->recorded_at->toIso8601String(),
                'listeners' => $item->listeners_count,
            ]);

        return Inertia::render('radio/Analytics', [
            'topSongs' => $topSongs,
            'topArtists' => $topArtists,
            'listenersTrend' => $listenersTrend,
        ]);
    }

    /**
     * Display integrations page.
     */
    public function integrations(): Response
    {
        return Inertia::render('radio/Integrations');
    }

    /**
     * Display plugins page.
     */
    public function plugins(): Response
    {
        return Inertia::render('radio/Plugins');
    }

    /**
     * Display imports page.
     */
    public function imports(): Response
    {
        return Inertia::render('radio/Imports');
    }

    /**
     * Export all stations configurations as JSON.
     */
    public function export(): \Symfony\Component\HttpFoundation\Response
    {
        Gate::authorize('radio.view');

        $stations = RadioStation::with(['category', 'taxonomies', 'collections'])->get();
        $exportData = [];

        foreach ($stations as $station) {
            $category = $station->category;
            $genres = $station->genres()->pluck('name')->toArray();
            $countries = $station->countries()->pluck('name')->toArray();
            $languages = $station->languages()->pluck('name')->toArray();
            $tags = $station->tagsTaxonomy()->pluck('name')->toArray();

            $exportData[] = [
                'name' => $station->name,
                'slug' => $station->slug,
                'description' => $station->description,
                'website' => $station->website,
                'country' => $station->country,
                'language' => $station->language,
                'genre' => $station->genre,
                'status' => $station->status,
                'visibility' => $station->visibility,
                'stream_url' => $station->stream_url,
                'api_base_url' => $station->api_base_url,
                'station_identifier' => $station->station_identifier,
                'mount_name' => $station->mount_name,
                'codec' => $station->codec,
                'bitrate' => $station->bitrate,
                'supports_metadata' => $station->supports_metadata,
                'supports_history' => $station->supports_history,
                'supports_listeners' => $station->supports_listeners,
                'supports_artwork' => $station->supports_artwork,
                'supports_requests' => $station->supports_requests,
                'seo_title' => $station->seo_title,
                'seo_description' => $station->seo_description,
                'settings_json' => $station->settings_json,
                'category_name' => $category?->name,
                'collections' => $station->collections->pluck('slug')->toArray(),
                'tags_list' => $tags,
            ];
        }

        $json = json_encode($exportData, JSON_PRETTY_PRINT);
        $filename = 'radio_stations_export_'.now()->format('Y_m_d_His').'.json';

        return response($json, 200, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Import stations configurations from JSON.
     */
    public function import(Request $request): RedirectResponse
    {
        Gate::authorize('radio.create');

        $request->validate([
            'file' => ['required', 'file', 'mimes:json'],
            'policy' => ['required', 'string', 'in:overwrite,skip,rename'],
        ]);

        $file = $request->file('file');
        $policy = $request->input('policy');

        $importData = json_decode(file_get_contents($file->getRealPath()), true);

        if (! is_array($importData)) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('Invalid import file format.')]);

            return redirect()->back();
        }

        $importedCount = 0;
        $updatedCount = 0;
        $skippedCount = 0;

        DB::transaction(function () use ($importData, $policy, &$importedCount, &$updatedCount, &$skippedCount) {
            foreach ($importData as $item) {
                $slug = $item['slug'] ?? Str::slug($item['name']);
                $existing = RadioStation::where('slug', $slug)->first();

                if ($existing) {
                    if ($policy === 'skip') {
                        $skippedCount++;

                        continue;
                    }

                    if ($policy === 'overwrite') {
                        $stationData = $item;
                        unset($stationData['category_name'], $stationData['collections'], $stationData['tags_list']);

                        if (! empty($item['category_name'])) {
                            $cat = RadioCategory::firstOrCreate([
                                'slug' => Str::slug($item['category_name']),
                            ], [
                                'name' => $item['category_name'],
                            ]);
                            $stationData['category_id'] = $cat->id;
                        }

                        $this->stationService->update($existing, $stationData);

                        if (isset($item['collections'])) {
                            $collectionIds = RadioCollection::whereIn('slug', $item['collections'])->pluck('id')->toArray();
                            $existing->collections()->sync($collectionIds);
                        }

                        $updatedCount++;

                        continue;
                    }

                    if ($policy === 'rename') {
                        $originalSlug = $slug;
                        $count = 1;
                        while (RadioStation::where('slug', $slug)->exists()) {
                            $slug = $originalSlug.'-'.$count++;
                        }
                        $item['slug'] = $slug;
                        $item['name'] = $item['name'].' (Imported)';
                    }
                }

                $stationData = $item;
                unset($stationData['category_name'], $stationData['collections'], $stationData['tags_list']);

                if (! empty($item['category_name'])) {
                    $cat = RadioCategory::firstOrCreate([
                        'slug' => Str::slug($item['category_name']),
                    ], [
                        'name' => $item['category_name'],
                    ]);
                    $stationData['category_id'] = $cat->id;
                }

                $newStation = $this->stationService->create($stationData);

                if (isset($item['collections'])) {
                    $collectionIds = RadioCollection::whereIn('slug', $item['collections'])->pluck('id')->toArray();
                    $newStation->collections()->sync($collectionIds);
                }

                $importedCount++;
            }
        });

        $message = sprintf(
            __('Import completed: %d imported, %d updated, %d skipped.'),
            $importedCount,
            $updatedCount,
            $skippedCount
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return redirect()->back();
    }

    /**
     * Get the list of genre names for dropdown suggestions.
     *
     * @return array<int, string>
     */
    protected function genreList(): array
    {
        return RadioGenre::orderBy('name')->pluck('name')->toArray();
    }

    /**
     * Delete storage file helper.
     */
    protected function deleteFile(?string $url): void
    {
        if (! $url) {
            return;
        }

        // Extract relative path from the storage URL robustly
        $storageBase = Storage::url('');
        $path = null;

        if ($storageBase && str_starts_with($url, $storageBase)) {
            $path = substr($url, strlen($storageBase));
        } else {
            // Fallback: extract path segment after /storage/
            if (preg_match('#/storage/(.+)$#', $url, $matches)) {
                $path = $matches[1];
            }
        }

        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * Toggle a plugin status.
     */
    public function togglePlugin(Request $request): RedirectResponse
    {
        $request->validate([
            'plugin' => 'required|string|in:lyrics',
            'enabled' => 'required|boolean',
        ]);

        $plugin = $request->input('plugin');
        $enabled = $request->boolean('enabled');

        Setting::set($plugin.'_plugin_enabled', $enabled ? 'true' : 'false');

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $enabled ? __('Plugin enabled successfully.') : __('Plugin disabled successfully.'),
        ]);

        return redirect()->back();
    }

    /**
     * Display the lyrics file manager.
     */
    public function lyricsManager(Request $request): Response
    {
        if (Setting::get('lyrics_plugin_enabled', 'false') !== 'true') {
            abort(403, 'Lyrics plugin is disabled.');
        }

        $search = $request->input('search');
        $page = max((int) $request->input('page', 1), 1);
        $perPage = 50;

        $lrcFiles = [];
        try {
            $storageFiles = Storage::disk('local')->files('lyrics/lrc');
            foreach ($storageFiles as $file) {
                if (pathinfo($file, PATHINFO_EXTENSION) === 'lrc') {
                    $basename = pathinfo($file, PATHINFO_BASENAME);
                    if ($search) {
                        if (stripos($basename, $search) !== false) {
                            $lrcFiles[] = $file;
                        }
                    } else {
                        $lrcFiles[] = $file;
                    }
                }
            }
        } catch (\Throwable) {
            // storage doesn't exist yet or empty
        }

        // Natural sort by filename (case-insensitive alphabetical)
        natcasesort($lrcFiles);
        // Convert back to index array after natcasesort
        $lrcFiles = array_values($lrcFiles);

        $totalCount = count($lrcFiles);
        $lastPage = max((int) ceil($totalCount / $perPage), 1);
        $page = min($page, $lastPage);
        $offset = ($page - 1) * $perPage;

        $pagedFiles = array_slice($lrcFiles, $offset, $perPage);
        $filesData = [];

        foreach ($pagedFiles as $file) {
            try {
                $filesData[] = [
                    'name' => pathinfo($file, PATHINFO_BASENAME),
                    'size' => $this->formatBytes(Storage::disk('local')->size($file)),
                    'uploaded_at' => Carbon::createFromTimestamp(Storage::disk('local')->lastModified($file))->toIso8601String(),
                ];
            } catch (\Throwable) {
                // skip file if deleted in the meantime
            }
        }

        $paginator = new LengthAwarePaginator(
            $filesData,
            $totalCount,
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        return Inertia::render('radio/LyricsManager', [
            'files' => $paginator->toArray(),
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    /**
     * Check if any files from the uploaded batch already exist in the lyrics directory.
     */
    public function checkLyricDuplicates(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        if (Setting::get('lyrics_plugin_enabled', 'false') !== 'true') {
            abort(403, 'Lyrics plugin is disabled.');
        }

        $request->validate([
            'files' => 'required|array',
            'files.*' => 'required|string',
        ]);

        $filenames = $request->input('files');
        $duplicates = [];

        foreach ($filenames as $filename) {
            $filename = basename($filename);
            $filePath = 'lyrics/lrc/'.$filename;
            if (Storage::disk('local')->exists($filePath)) {
                $duplicates[] = $filename;
            }
        }

        return response()->json([
            'duplicates' => $duplicates,
        ]);
    }

    /**
     * Upload a .lrc file.
     */
    public function uploadLyricFile(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        if (Setting::get('lyrics_plugin_enabled', 'false') !== 'true') {
            abort(403, 'Lyrics plugin is disabled.');
        }

        $request->validate([
            'file' => 'required|file|max:1024', // max 1MB
        ]);

        $file = $request->file('file');

        // Ensure extension is .lrc
        if ($file->getClientOriginalExtension() !== 'lrc') {
            if ($request->wantsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => __('Only .lrc files are allowed.'),
                ], 422);
            }

            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('Only .lrc files are allowed.'),
            ]);

            return redirect()->back();
        }

        $filename = basename($file->getClientOriginalName());
        // Sanitize: strip characters outside alphanumeric, dash, underscore, dot, space
        $filename = preg_replace('/[^a-zA-Z0-9\-_ .]/', '_', $filename);
        $filePath = 'lyrics/lrc/'.$filename;

        // Check overwrite policy
        $overwrite = filter_var($request->input('overwrite', 'true'), FILTER_VALIDATE_BOOLEAN);
        if (! $overwrite && Storage::disk('local')->exists($filePath)) {
            if ($request->wantsJson()) {
                return response()->json([
                    'status' => 'skipped',
                    'message' => __('File already exists and overwrite is disabled.'),
                ]);
            }

            Inertia::flash('toast', [
                'type' => 'info',
                'message' => __('File already exists and overwrite is disabled.'),
            ]);

            return redirect()->back();
        }

        // Store on local disk under lyrics/lrc
        $file->storeAs('lyrics/lrc', $filename, 'local');

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => __('File uploaded successfully.'),
            ]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('File uploaded successfully.'),
        ]);

        return redirect()->back();
    }

    /**
     * Delete a .lrc file.
     */
    public function deleteLyricFile(string $filename): RedirectResponse
    {
        if (Setting::get('lyrics_plugin_enabled', 'false') !== 'true') {
            abort(403, 'Lyrics plugin is disabled.');
        }

        $filename = basename($filename);
        $filePath = 'lyrics/lrc/'.$filename;

        if (Storage::disk('local')->exists($filePath)) {
            Storage::disk('local')->delete($filePath);
            Inertia::flash('toast', [
                'type' => 'success',
                'message' => __('Lyric file deleted successfully.'),
            ]);
        } else {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('Lyric file not found.'),
            ]);
        }

        return redirect()->back();
    }

    protected function formatBytes(int $bytes, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));

        return round($bytes, $precision).' '.$units[$pow];
    }
}
