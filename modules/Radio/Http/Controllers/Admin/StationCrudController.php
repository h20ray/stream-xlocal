<?php

namespace Modules\Radio\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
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
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Services\StationService;

class StationCrudController extends Controller
{
    public function __construct(
        protected StationService $stationService,
    ) {}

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

    public function create(): Response
    {
        $categories = RadioCategory::orderBy('name')->get();
        $collections = RadioCollection::orderBy('name')->get();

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
            'availableProviders' => $availableProviders,
        ]);
    }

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
            'radiojar' => filter_var(Setting::get('provider_radiojar_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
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
            $validated['settings_json']['pwa_icon_url'] = Storage::url($path);
        }

        $station = $action->handle($validated);

        if ($request->filled('collections')) {
            $station->collections()->sync($request->input('collections'));
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Radio station created successfully.')]);

        return redirect()->route('admin.radio.stations.index');
    }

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
            $this->deleteFile($station->settings_json['pwa_icon_url'] ?? null);
            $path = $request->file('pwa_icon')->store('radio/pwa_icons', 'public');
            if (! isset($validated['settings_json'])) {
                $validated['settings_json'] = $station->settings_json ?? [];
            }
            $validated['settings_json']['pwa_icon_url'] = Storage::url($path);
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

    protected function genreList(): array
    {
        return RadioGenre::orderBy('name')->pluck('name')->toArray();
    }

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
