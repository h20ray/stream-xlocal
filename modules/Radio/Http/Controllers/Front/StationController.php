<?php

declare(strict_types=1);

namespace Modules\Radio\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Services\SeoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Radio\Actions\BuildStationProfileAction;
use Modules\Radio\Jobs\FetchStationMetadataJob;
use Modules\Radio\Models\RadioStation;

class StationController extends Controller
{
    /**
     * Display a single station profile page.
     */
    public function show(Request $request, string $country, string $slug): Response
    {
        $station = RadioStation::public()
            ->where(function ($query) use ($slug) {
                $query->where('slug', $slug)
                    ->orWhere('custom_slug', $slug);
            })
            ->when(strtolower($country) !== 'intl', function ($query) use ($country) {
                $query->where(function ($q) use ($country) {
                    $q->whereRaw('LOWER(country) = ?', [strtolower($country)])
                        ->orWhereNull('country')
                        ->orWhere('country', '');
                });
            })
            ->with(['metadataCache', 'activePromotions', 'galleryImages', 'taxonomies', 'category', 'network', 'followers'])
            ->withCount('followers')
            ->firstOrFail();

        // 1. Use eager-loaded metadataCache (dispatch background job if missing or stale >15s without blocking HTTP response)
        $cache = $station->metadataCache;
        if (! $cache || ! $cache->updated_at || $cache->updated_at->diffInSeconds(now()) > 15) {
            FetchStationMetadataJob::dispatch($station);
        }

        // 2. Build SEO sharing data
        SeoService::forStation($station);

        BuildStationProfileAction::sharePwaView($station);

        $props = (new BuildStationProfileAction)->handle($station, $request);
        $props['isLoading'] = false;

        return Inertia::render('front/StationDetail', $props);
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
