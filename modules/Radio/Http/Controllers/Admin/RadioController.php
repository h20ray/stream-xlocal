<?php

namespace Modules\Radio\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Radio\Actions\CreateStationAction;
use Modules\Radio\Actions\DeleteStationAction;
use Modules\Radio\Actions\UpdateStationAction;
use Modules\Radio\Contracts\ProviderContract;
use Modules\Radio\Http\Requests\Admin\CreateStationRequest;
use Modules\Radio\Http\Requests\Admin\QuickEditStationRequest;
use Modules\Radio\Http\Requests\Admin\UpdateStationRequest;
use Modules\Radio\Http\Resources\CategoryResource;
use Modules\Radio\Http\Resources\CollectionResource;
use Modules\Radio\Http\Resources\SongHistoryResource;
use Modules\Radio\Http\Resources\StationResource;
use Modules\Radio\Models\RadioCategory;
use Modules\Radio\Models\RadioCollection;
use Modules\Radio\Models\RadioGenre;
use Modules\Radio\Models\RadioMetadataCache;
use Modules\Radio\Models\RadioStation;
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

        $availableProviders = [
            'azuracast' => filter_var(Setting::get('provider_azuracast_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
            'icecast' => filter_var(Setting::get('provider_icecast_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
            'shoutcast' => filter_var(Setting::get('provider_shoutcast_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
            'revma' => filter_var(Setting::get('provider_revma_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
            'manual' => filter_var(Setting::get('provider_manual_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
        ];

        return Inertia::render('radio/CreateWizard', [
            'categories' => CategoryResource::collection($categories),
            'genres' => $this->genreList(),
            'collections' => CollectionResource::collection($collections),
            'availableProviders' => $availableProviders,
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

        $availableProviders = [
            'azuracast' => filter_var(Setting::get('provider_azuracast_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
            'icecast' => filter_var(Setting::get('provider_icecast_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
            'shoutcast' => filter_var(Setting::get('provider_shoutcast_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
            'revma' => filter_var(Setting::get('provider_revma_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
            'manual' => filter_var(Setting::get('provider_manual_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
        ];

        return Inertia::render('radio/Edit', [
            'station' => new StationResource($station),
            'categories' => CategoryResource::collection($categories),
            'genres' => $this->genreList(),
            'collections' => CollectionResource::collection($collections),
            'availableProviders' => $availableProviders,
        ]);
    }

    /**
     * Store a newly created radio station.
     */
    public function store(CreateStationRequest $request, CreateStationAction $action): RedirectResponse
    {
        $validated = $request->validated();

        if ($request->hasFile('logo')) {
            $path = $request->file('logo')->store('radio/logos', 'public');
            $validated['logo_url'] = Storage::url($path);
        }

        if ($request->hasFile('banner')) {
            $path = $request->file('banner')->store('radio/banners', 'public');
            $validated['banner_url'] = Storage::url($path);
        }

        if ($request->hasFile('cover')) {
            $path = $request->file('cover')->store('radio/covers', 'public');
            $validated['cover_url'] = Storage::url($path);
            if (! isset($validated['settings_json'])) {
                $validated['settings_json'] = [];
            }
            $validated['settings_json']['default_artwork_url'] = Storage::url($path);
        }

        if ($request->hasFile('pwa_icon')) {
            $path = $request->file('pwa_icon')->store('radio/pwa_icons', 'public');
            if (! isset($validated['settings_json'])) {
                $validated['settings_json'] = [];
            }
            $validated['settings_json']['pwa_icon'] = Storage::url($path);
        }

        $station = $action->handle($validated);

        if ($request->filled('collections')) {
            $station->collections()->sync($request->input('collections'));
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Radio station created successfully.')]);

        return redirect()->route('admin.radio.stations.index');
    }

    /**
     * Update an existing radio station.
     */
    public function update(UpdateStationRequest $request, int $id, UpdateStationAction $action): RedirectResponse
    {
        $station = RadioStation::findOrFail($id);
        $validated = $request->validated();

        if ($request->hasFile('logo')) {
            $this->deleteFile($station->logo_url);
            $path = $request->file('logo')->store('radio/logos', 'public');
            $validated['logo_url'] = Storage::url($path);
        }

        if ($request->hasFile('banner')) {
            $this->deleteFile($station->banner_url);
            $path = $request->file('banner')->store('radio/banners', 'public');
            $validated['banner_url'] = Storage::url($path);
        }

        if ($request->hasFile('cover')) {
            $this->deleteFile($station->cover_url);
            $path = $request->file('cover')->store('radio/covers', 'public');
            $validated['cover_url'] = Storage::url($path);
            if (! isset($validated['settings_json'])) {
                $validated['settings_json'] = $station->settings_json ?? [];
            }
            $validated['settings_json']['default_artwork_url'] = Storage::url($path);
        }

        if ($request->hasFile('pwa_icon')) {
            $path = $request->file('pwa_icon')->store('radio/pwa_icons', 'public');
            if (! isset($validated['settings_json'])) {
                $validated['settings_json'] = $station->settings_json ?? [];
            }
            $validated['settings_json']['pwa_icon'] = Storage::url($path);
        }

        $action->handle($station, $validated);

        if ($request->has('collections')) {
            $station->collections()->sync($request->input('collections', []));
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Radio station updated successfully.')]);

        return redirect()->back();
    }

    /**
     * Quick update station fields inline from table.
     */
    public function quickUpdate(QuickEditStationRequest $request, int $id, UpdateStationAction $action): RedirectResponse
    {
        $station = RadioStation::findOrFail($id);
        $action->handle($station, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Station updated successfully.')]);

        return redirect()->back();
    }

    /**
     * Duplicate a radio station.
     */
    public function duplicate(int $id): RedirectResponse
    {
        $station = RadioStation::with('collections')->findOrFail($id);
        $newStation = $this->stationService->duplicate($station);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Station duplicated as ":name".', ['name' => $newStation->name])]);

        return redirect()->route('admin.radio.stations.edit', $newStation->id);
    }

    /**
     * Delete a radio station.
     */
    public function destroy(int $id, DeleteStationAction $action): RedirectResponse
    {
        Gate::authorize('radio.delete');

        $station = RadioStation::findOrFail($id);

        $this->deleteFile($station->logo_url);
        $this->deleteFile($station->banner_url);
        $this->deleteFile($station->cover_url);

        $action->handle($station);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Radio station deleted successfully.')]);

        return redirect()->route('admin.radio.stations.index');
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
     * SSE Event Stream endpoint.
     */
    public function stream(int $id): StreamedResponse
    {
        return new StreamedResponse(function () use ($id) {
            set_time_limit(0);
            ignore_user_abort(true);

            echo ":ok\n\n";
            if (ob_get_level() > 0) {
                ob_flush();
            }
            flush();

            $lastUpdate = null;
            $maxIterations = 60; // 60 seconds max loop duration to free PHP worker cleanly
            $iterations = 0;

            while (true) {
                if (connection_aborted() || $iterations++ >= $maxIterations) {
                    break;
                }

                $data = Cache::get("radio:{$id}:metadata");

                if (! $data) {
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
                        Cache::put("radio:{$id}:metadata", $data, config('radio.cache_ttl', 3));
                    }
                }

                if (! $data) {
                    echo ": station {$id} offline\n\n";
                    if (ob_get_level() > 0) {
                        ob_flush();
                    }
                    flush();
                    sleep(5);

                    continue;
                }

                if ($lastUpdate === null || $data['updated_at'] !== $lastUpdate) {
                    echo 'data: '.json_encode($data)."\n\n";
                    if (ob_get_level() > 0) {
                        ob_flush();
                    }
                    flush();
                    $lastUpdate = $data['updated_at'];
                } elseif ($iterations % 15 === 0) {
                    // Send periodic keepalive ping to prevent proxy/firewall idle disconnects
                    echo ":keepalive\n\n";
                    if (ob_get_level() > 0) {
                        ob_flush();
                    }
                    flush();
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

        $storageBase = Storage::url('');
        $path = null;

        if ($storageBase && str_starts_with($url, $storageBase)) {
            $path = substr($url, strlen($storageBase));
        } else {
            if (preg_match('#/storage/(.+)$#', $url, $matches)) {
                $path = $matches[1];
            }
        }

        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
