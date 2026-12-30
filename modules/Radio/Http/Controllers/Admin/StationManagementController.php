<?php

namespace Modules\Radio\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\ListReturnUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Radio\Actions\CreateStationAction;
use Modules\Radio\Actions\DeleteStationAction;
use Modules\Radio\Actions\UpdateStationAction;
use Modules\Radio\Http\Requests\Admin\CreateStationRequest;
use Modules\Radio\Http\Requests\Admin\QuickEditStationRequest;
use Modules\Radio\Http\Requests\Admin\UpdateStationRequest;
use Modules\Radio\Http\Resources\CategoryResource;
use Modules\Radio\Http\Resources\CollectionResource;
use Modules\Radio\Http\Resources\StationResource;
use Modules\Radio\Models\RadioCategory;
use Modules\Radio\Models\RadioCollection;
use Modules\Radio\Models\RadioGenre;
use Modules\Radio\Models\RadioNetwork;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Services\Image\RadioImageUploadService;
use Modules\Radio\Services\StationSearchService;
use Modules\Radio\Services\StationService;
use Modules\Radio\Services\StationTeam;

class StationManagementController extends Controller
{
    public function __construct(
        protected StationService $stationService,
        protected RadioImageUploadService $imageService,
        protected StationTeam $stationTeam,
        protected StationSearchService $stationSearchService,
    ) {}

    public function index(Request $request): Response
    {
        ListReturnUrl::remember($request, 'admin.radio.stations');

        $query = RadioStation::with(['category', 'metadataCache', 'collections']);

        if ($request->filled('search')) {
            $this->stationSearchService->applyToQuery(
                $query,
                (string) $request->input('search'),
                includeDescription: false,
            );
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

    public function create(Request $request): Response
    {
        $categories = RadioCategory::orderBy('name')->get();
        $collections = RadioCollection::orderBy('name')->get();
        $networks = RadioNetwork::orderBy('name')->get(['id', 'name', 'slug']);

        $availableProviders = [
            'azuracast' => filter_var(Setting::get('provider_azuracast_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
            'icecast' => filter_var(Setting::get('provider_icecast_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
            'shoutcast' => filter_var(Setting::get('provider_shoutcast_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
            'revma' => filter_var(Setting::get('provider_revma_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
            'radiojar' => filter_var(Setting::get('provider_radiojar_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
            'manual' => filter_var(Setting::get('provider_manual_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
        ];

        return Inertia::render('radio/CreateWizard', [
            'categories' => CategoryResource::collection($categories),
            'genres' => $this->genreList(),
            'collections' => CollectionResource::collection($collections),
            'networks' => $networks,
            'availableProviders' => $availableProviders,
            'backUrl' => ListReturnUrl::resolve($request, 'admin.radio.stations', route('admin.radio.stations.index')),
        ]);
    }

    public function edit(Request $request, int $id): Response
    {
        $station = RadioStation::with(['category', 'network', 'metadataCache', 'collections', 'promotions', 'activePromotions', 'routeAlias', 'managers'])->findOrFail($id);
        $categories = RadioCategory::orderBy('name')->get();
        $collections = RadioCollection::orderBy('name')->get();
        $networks = RadioNetwork::orderBy('name')->get(['id', 'name', 'slug']);

        $availableProviders = [
            'azuracast' => filter_var(Setting::get('provider_azuracast_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
            'icecast' => filter_var(Setting::get('provider_icecast_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
            'shoutcast' => filter_var(Setting::get('provider_shoutcast_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
            'revma' => filter_var(Setting::get('provider_revma_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
            'radiojar' => filter_var(Setting::get('provider_radiojar_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
            'manual' => filter_var(Setting::get('provider_manual_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
        ];

        return Inertia::render('radio/Edit', [
            'station' => (new StationResource($station))->withSecrets(),
            'team' => $this->stationTeam->rows($station),
            'teamAccessLevels' => StationTeam::accessLevels(),
            'categories' => CategoryResource::collection($categories),
            'genres' => $this->genreList(),
            'collections' => CollectionResource::collection($collections),
            'networks' => $networks,
            'availableProviders' => $availableProviders,
            'backUrl' => ListReturnUrl::resolve($request, 'admin.radio.stations', route('admin.radio.stations.index')),
        ]);
    }

    public function store(CreateStationRequest $request, CreateStationAction $action): RedirectResponse
    {
        $validated = $request->validated();

        if ($request->hasFile('logo')) {
            $validated['logo_url'] = $this->imageService->uploadStationImage($request->file('logo'), 'logo');
        }

        if ($request->hasFile('banner')) {
            $validated['banner_url'] = $this->imageService->uploadStationImage($request->file('banner'), 'banner');
        }

        if ($request->hasFile('cover')) {
            $validated['cover_url'] = $this->imageService->uploadStationImage($request->file('cover'), 'cover');
            if (! isset($validated['settings_json'])) {
                $validated['settings_json'] = [];
            }
            $validated['settings_json']['default_artwork_url'] = $validated['cover_url'];
        }

        if ($request->hasFile('pwa_icon')) {
            if (! isset($validated['settings_json'])) {
                $validated['settings_json'] = [];
            }
            $validated['settings_json']['pwa_icon_url'] = $this->imageService->uploadStationImage($request->file('pwa_icon'), 'pwa_icon');
        }

        $station = $action->handle($validated);

        if ($request->filled('collections')) {
            $station->collections()->sync($request->input('collections'));
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Radio station created successfully.')]);

        return redirect(ListReturnUrl::resolve($request, 'admin.radio.stations', route('admin.radio.stations.index')));
    }

    public function update(UpdateStationRequest $request, int $id, UpdateStationAction $action): RedirectResponse
    {
        $station = RadioStation::findOrFail($id);
        $validated = $request->validated();

        if ($request->hasFile('logo')) {
            $validated['logo_url'] = $this->imageService->uploadStationImage($request->file('logo'), 'logo', $station->logo_url);
        }

        if ($request->hasFile('banner')) {
            $validated['banner_url'] = $this->imageService->uploadStationImage($request->file('banner'), 'banner', $station->banner_url);
        }

        if ($request->hasFile('cover')) {
            $validated['cover_url'] = $this->imageService->uploadStationImage($request->file('cover'), 'cover', $station->cover_url);
            if (! isset($validated['settings_json'])) {
                $validated['settings_json'] = $station->settings_json ?? [];
            }
            $validated['settings_json']['default_artwork_url'] = $validated['cover_url'];
        }

        if ($request->hasFile('pwa_icon')) {
            $oldPwaUrl = $station->settings_json['pwa_icon_url'] ?? null;
            if (! isset($validated['settings_json'])) {
                $validated['settings_json'] = $station->settings_json ?? [];
            }
            $validated['settings_json']['pwa_icon_url'] = $this->imageService->uploadStationImage($request->file('pwa_icon'), 'pwa_icon', $oldPwaUrl);
        }

        $action->handle($station, $validated);

        if ($request->has('collections')) {
            $station->collections()->sync($request->input('collections', []));
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Radio station updated successfully.')]);

        return redirect()->back();
    }

    public function quickUpdate(QuickEditStationRequest $request, int $id, UpdateStationAction $action): RedirectResponse
    {
        $station = RadioStation::findOrFail($id);
        $action->handle($station, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Station updated successfully.')]);

        return redirect()->back();
    }

    public function duplicate(int $id): RedirectResponse
    {
        $station = RadioStation::with('collections')->findOrFail($id);
        $newStation = $this->stationService->duplicate($station);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Station duplicated as ":name".', ['name' => $newStation->name])]);

        return redirect()->route('admin.radio.stations.edit', $newStation->id);
    }

    public function destroy(Request $request, int $id, DeleteStationAction $action): RedirectResponse
    {
        Gate::authorize('radio.delete');

        $station = RadioStation::findOrFail($id);

        $this->imageService->deleteImage($station->logo_url);
        $this->imageService->deleteImage($station->banner_url);
        $this->imageService->deleteImage($station->cover_url);
        $this->imageService->deleteImage($station->settings_json['pwa_icon_url'] ?? null);

        $action->handle($station);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Radio station deleted successfully.')]);

        return redirect(ListReturnUrl::resolve($request, 'admin.radio.stations', route('admin.radio.stations.index')));
    }

    /**
     * @return array<int, string>
     */
    protected function genreList(): array
    {
        return RadioGenre::orderBy('name')->pluck('name')->toArray();
    }
}
