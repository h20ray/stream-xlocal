<?php

namespace App\Http\Controllers;

use App\Models\RouteAlias;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Radio\Actions\BuildStationProfileAction;
use Modules\Radio\Models\RadioStation;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class RouteAliasController extends Controller
{
    /**
     * Resolve a route alias and render the appropriate page.
     */
    public function __invoke(Request $request): Response|SymfonyResponse
    {
        $path = ltrim($request->path(), '/');

        $alias = RouteAlias::where('alias', $path)->first();

        $station = null;

        if ($alias) {
            $model = $alias->aliasable;
            if ($model instanceof RadioStation) {
                $station = $model;
            }
        } else {
            // Also check if there is a premium station with this default slug
            $model = RadioStation::where('slug', $path)->first();
            if ($model && $model->isPremium()) {
                $station = $model;
            }
        }

        if (! $station) {
            abort(404);
        }

        if ($station->status !== 'published' || $station->visibility !== 'public') {
            abort(404);
        }

        $station->load(['metadataCache', 'activePromotions', 'galleryImages', 'taxonomies', 'category', 'routeAlias']);
        $station->loadCount('followers');

        // Share dynamic PWA settings for premium stations (mirrors StationController)
        if ($station->isPremium()) {
            View::share('pwaManifestUrl', route('pwa.manifest', ['station_id' => $station->id]));
            if ($station->primary_color) {
                View::share('pwaThemeColor', $station->primary_color);
            }
        }

        $props = (new BuildStationProfileAction)->handle($station, $request);

        return Inertia::render('front/Stations/Show', $props);
    }
}
