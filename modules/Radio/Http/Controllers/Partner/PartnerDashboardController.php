<?php

namespace Modules\Radio\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Radio\Http\Resources\StationResource;
use Modules\Radio\Models\RadioStation;

class PartnerDashboardController extends Controller
{
    /**
     * Display the partner dashboard overview.
     */
    public function overview(Request $request): Response
    {
        $station = $this->resolveStation($request);

        $station->load(['metadataCache', 'activePromotions', 'galleryImages']);
        $station->loadCount('followers');

        return Inertia::render('partner/Overview', [
            'station' => new StationResource($station),
        ]);
    }

    /**
     * Display the branding settings page.
     */
    public function branding(Request $request): Response
    {
        $station = $this->resolveStation($request);

        return Inertia::render('partner/Branding', [
            'station' => new StationResource($station),
        ]);
    }

    /**
     * Update the station branding settings.
     */
    public function updateBranding(Request $request): RedirectResponse
    {
        $station = $this->resolveStation($request);

        $validated = $request->validate([
            'primary_color' => ['nullable', 'string', 'max:7'],
            'secondary_color' => ['nullable', 'string', 'max:7'],
            'accent_color' => ['nullable', 'string', 'max:7'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'banner' => ['nullable', 'image', 'max:4096'],
            'cover' => ['nullable', 'image', 'max:4096'],
        ]);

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
        }

        // Clean up fields not in model
        unset($validated['logo'], $validated['banner'], $validated['cover']);

        $station->update($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Branding updated successfully.')]);

        return back();
    }

    /**
     * Display the SEO settings page.
     */
    public function seo(Request $request): Response
    {
        $station = $this->resolveStation($request);

        $station->load('routeAlias');

        return Inertia::render('partner/Seo', [
            'station' => new StationResource($station),
        ]);
    }

    /**
     * Update the station SEO settings.
     */
    public function updateSeo(Request $request): RedirectResponse
    {
        $station = $this->resolveStation($request);

        $validated = $request->validate([
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:500'],
            'custom_slug' => ['nullable', 'string', 'max:255', 'alpha_dash', 'unique:route_aliases,alias,'.($station->routeAlias?->id ?? 'NULL')],
        ]);

        if (! empty($validated['custom_slug']) && ! $station->isPremium()) {
            throw ValidationException::withMessages([
                'custom_slug' => [__('validation.custom_slug_premium_only')],
            ]);
        }

        $station->update([
            'seo_title' => $validated['seo_title'],
            'seo_description' => $validated['seo_description'],
            'custom_slug' => $validated['custom_slug'],
        ]);

        // Manage route alias
        if (! empty($validated['custom_slug'])) {
            $station->routeAlias()->updateOrCreate(
                ['model_type' => $station->getMorphClass(), 'model_id' => $station->id],
                ['alias' => $validated['custom_slug']]
            );
        } else {
            $station->routeAlias()?->delete();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('SEO settings updated successfully.')]);

        return back();
    }

    /**
     * Display the analytics page.
     */
    public function analytics(Request $request): Response
    {
        $station = $this->resolveStation($request);
        $station->load(['activePromotions']);

        return Inertia::render('partner/Analytics', [
            'station' => new StationResource($station),
        ]);
    }

    /**
     * Display the media gallery.
     */
    public function media(Request $request): Response
    {
        $station = $this->resolveStation($request);

        return Inertia::render('partner/Media', [
            'station' => new StationResource($station->load('galleryImages')),
        ]);
    }

    /**
     * Display the team management page.
     */
    public function team(Request $request): Response
    {
        $station = $this->resolveStation($request);

        return Inertia::render('partner/Team', [
            'station' => new StationResource($station->load('managers')),
        ]);
    }

    /**
     * Resolve the station managed by the authenticated user.
     */
    protected function resolveStation(Request $request): RadioStation
    {
        $user = $request->user();

        $station = RadioStation::where('user_id', $user->id)->first();

        if (! $station) {
            $station = RadioStation::whereHas('managers', function ($query) use ($user) {
                $query->where('users.id', $user->id);
            })->first();
        }

        if (! $station) {
            abort(403, 'No station assigned to this account.');
        }

        return $station;
    }
}
