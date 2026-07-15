<?php

namespace Modules\Radio\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Radio\Http\Resources\StationResource;
use Modules\Radio\Models\RadioStation;

class FrontOfficeController extends Controller
{
    /**
     * Display the radio homepage.
     */
    public function home(): Response
    {
        $featured = RadioStation::public()
            ->promoted('featured')
            ->with(['metadataCache', 'activePromotions', 'category'])
            ->withCount('followers')
            ->orderByDesc('id')
            ->take(12)
            ->get();

        $latest = RadioStation::public()
            ->with(['metadataCache', 'category'])
            ->withCount('followers')
            ->latest()
            ->take(12)
            ->get();

        return Inertia::render('front/RadioHome', [
            'featured' => StationResource::collection($featured),
            'latest' => StationResource::collection($latest),
        ]);
    }

    /**
     * Display the radio discover/browse page.
     */
    public function discover(Request $request): Response
    {
        $query = RadioStation::public()
            ->with(['metadataCache', 'activePromotions', 'category'])
            ->withCount('followers');

        if ($request->filled('genre')) {
            $query->where('genre', $request->input('genre'));
        }

        if ($request->filled('country')) {
            $query->where('country', $request->input('country'));
        }

        if ($request->filled('language')) {
            $query->where('language', $request->input('language'));
        }

        if ($request->filled('q')) {
            $search = $request->input('q');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $stations = $query->orderByDesc('id')->paginate(24);

        return Inertia::render('front/RadioDiscover', [
            'stations' => StationResource::collection($stations),
            'filters' => $request->only(['genre', 'country', 'language', 'q']),
        ]);
    }

    /**
     * Display a single station profile page.
     */
    public function show(string $country, string $slug): Response
    {
        $station = RadioStation::public()
            ->where('country', $country)
            ->where('slug', $slug)
            ->with(['metadataCache', 'activePromotions', 'galleryImages', 'taxonomies', 'category'])
            ->withCount('followers')
            ->firstOrFail();

        return Inertia::render('front/StationProfile', [
            'station' => new StationResource($station),
        ]);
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
