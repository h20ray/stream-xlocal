<?php

namespace Modules\Radio\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use App\UserRole;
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
use Modules\Radio\Services\StationService;

class StationManagementController extends Controller
{
    public function __construct(
        protected StationService $stationService,
        protected RadioImageUploadService $imageService,
    ) {}

    public function index(Request $request): Response
    {
        $query = RadioStation::with(['category', 'metadataCache', 'collections']);

        if ($request->filled('search')) {
            $search = str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('genre', 'like', "%{$search}%")
                    ->orWhere('frequency', 'like', "%{$search}%");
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
        ]);
    }

    public function edit(int $id): Response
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

        $managers = [];

        foreach ($station->managers()->get() as $manager) {
            $managers[] = [
                'id' => $manager->id,
                'name' => $manager->name,
                'email' => $manager->email,
            ];
        }

        return Inertia::render('radio/Edit', [
            'station' => new StationResource($station),
            'managers' => $managers,
            'categories' => CategoryResource::collection($categories),
            'genres' => $this->genreList(),
            'collections' => CollectionResource::collection($collections),
            'networks' => $networks,
            'availableProviders' => $availableProviders,
        ]);
    }

    /**
     * Attach an existing account as a manager of the station. Plain listeners
     * are lifted to the RadioManager role; staff roles are left untouched.
     */
    public function attachManager(Request $request, int $id): RedirectResponse
    {
        Gate::authorize('radio.update');

        $station = RadioStation::findOrFail($id);

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user) {
            return back()->withErrors(['email' => __('No account found with that email address.')]);
        }

        if (in_array($user->role, [UserRole::User, UserRole::RadioManager], true)) {
            $user->role = UserRole::RadioManager;
            $user->save();
        }

        $station->managers()->syncWithoutDetaching([$user->id => ['role' => 'manager']]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __(':name can now manage :station.', ['name' => $user->name, 'station' => $station->name]),
        ]);

        return back();
    }

    /**
     * Detach a manager from the station. RadioManager accounts that no longer
     * manage any station are demoted back to the listener role.
     */
    public function detachManager(int $id, int $userId): RedirectResponse
    {
        Gate::authorize('radio.update');

        $station = RadioStation::findOrFail($id);
        $user = User::findOrFail($userId);

        $station->managers()->detach($user->id);

        if ($user->role === UserRole::RadioManager) {
            $stillManaging = RadioStation::whereHas('managers', function ($query) use ($user) {
                $query->where('users.id', $user->id);
            })->exists();

            if (! $stillManaging) {
                $user->role = UserRole::User;
                $user->save();
            }
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __(':name was removed from :station.', ['name' => $user->name, 'station' => $station->name]),
        ]);

        return back();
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

        return redirect()->route('admin.radio.stations.index');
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

    public function destroy(int $id, DeleteStationAction $action): RedirectResponse
    {
        Gate::authorize('radio.delete');

        $station = RadioStation::findOrFail($id);

        $this->imageService->deleteImage($station->logo_url);
        $this->imageService->deleteImage($station->banner_url);
        $this->imageService->deleteImage($station->cover_url);
        $this->imageService->deleteImage($station->settings_json['pwa_icon_url'] ?? null);

        $action->handle($station);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Radio station deleted successfully.')]);

        return redirect()->route('admin.radio.stations.index');
    }

    /**
     * @return array<int, string>
     */
    protected function genreList(): array
    {
        return RadioGenre::orderBy('name')->pluck('name')->toArray();
    }
}
