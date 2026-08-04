<?php

declare(strict_types=1);

namespace Modules\Radio\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Radio\Http\Resources\StationResource;
use Modules\Radio\Models\RadioStation;

class RadioController extends Controller
{
    /**
     * Display the radio homepage.
     */
    public function home(): Response
    {
        $featured = RadioStation::public()
            ->promoted('featured')
            ->with(['metadataCache', 'activePromotions', 'category', 'routeAlias'])
            ->withCount('followers')
            ->orderByDesc('id')
            ->take(12)
            ->get();

        $latest = RadioStation::public()
            ->with(['metadataCache', 'category', 'routeAlias'])
            ->withCount('followers')
            ->latest()
            ->take(12)
            ->get();

        return Inertia::render('front/Home', [
            'featured' => StationResource::collection($featured)->resolve(),
            'latest' => StationResource::collection($latest)->resolve(),
            'isLoading' => false,
        ]);
    }

    /**
     * Display the radio discover/browse page.
     */
    public function discover(Request $request): Response
    {
        $query = RadioStation::public()
            ->with(['metadataCache', 'activePromotions', 'category', 'routeAlias'])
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

        $siteTitle = Setting::get('site_title', config('app.name'));
        View::share('seoTitle', __('Discover Radio Stations').' - '.$siteTitle);

        return Inertia::render('front/Discover', [
            'stations' => StationResource::collection($stations),
            'filters' => (object) $request->only(['genre', 'country', 'language', 'q']),
            'isLoading' => false,
        ]);
    }
}
