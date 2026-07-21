<?php

declare(strict_types=1);

namespace Modules\Radio\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Radio\Actions\BuildStationProfileAction;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Services\MetadataService;

class StationController extends Controller
{
    /**
     * Display a single station profile page.
     */
    public function show(Request $request, string $country, string $slug): Response
    {
        $station = RadioStation::public()
            ->whereRaw('LOWER(country) = ?', [strtolower($country)])
            ->where('slug', $slug)
            ->with(['metadataCache', 'activePromotions', 'galleryImages', 'taxonomies', 'category', 'followers'])
            ->withCount('followers')
            ->firstOrFail();

        // 1. On-demand Cache Sync if stale (older than 15 seconds)
        $cache = app(MetadataService::class)->syncIfStale($station);

        // 2. Build SEO sharing data
        $siteTitle = Setting::get('site_title', config('app.name'));

        $currentSong = ($cache && $cache->title && $cache->title !== 'Offline' && $cache->title !== 'Unknown')
            ? "{$cache->title} - {$cache->artist}"
            : null;

        $defaultTitle = $currentSong
            ? __(':song | Live on :station', ['song' => $currentSong, 'station' => $station->name])
            : "{$station->name} - {$siteTitle}";

        $seoTitle = $station->seo_title ?: $defaultTitle;
        $seoDescription = $station->seo_description ?: ($station->description ?: Setting::get('radio_seo_default_description', 'Listen to live radio stations'));

        $seoOgImage = $station->banner_url ?: ($station->cover_url ?: ($station->logo_url ?: Setting::get('radio_seo_default_og_image', '')));
        if ($seoOgImage && ! str_starts_with($seoOgImage, 'http://') && ! str_starts_with($seoOgImage, 'https://')) {
            $seoOgImage = url($seoOgImage);
        }

        $keywords = [$station->genre, Setting::get('radio_seo_meta_keywords', 'radio, streaming, live')];
        $seoKeywords = implode(', ', array_filter($keywords));

        View::share('seoTitle', $seoTitle);
        View::share('seoDescription', $seoDescription);
        View::share('seoOgImage', $seoOgImage);
        View::share('seoKeywords', $seoKeywords);

        // 3. Dynamic PWA settings for premium stations
        if ($station->isPremium()) {
            View::share('pwaManifestUrl', route('pwa.manifest', ['station_id' => $station->id]));
            if ($station->primary_color) {
                View::share('pwaThemeColor', $station->primary_color);
            }
        }

        $props = (new BuildStationProfileAction)->handle($station, $request);

        return Inertia::render('front/Stations/Show', $props);
    }

    /**
     * Toggle follow/unfollow for a station.
     */
    public function toggleFollow(Request $request, int $id): RedirectResponse
    {
        $station = RadioStation::public()->findOrFail($id);
        $user = $request->user();

        $station->followers()->toggle($user->id);

        return back();
    }
}
