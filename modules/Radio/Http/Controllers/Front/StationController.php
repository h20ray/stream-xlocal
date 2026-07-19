<?php

declare(strict_types=1);

namespace Modules\Radio\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Radio\Actions\BuildStationProfileAction;
use Modules\Radio\Models\RadioStation;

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
