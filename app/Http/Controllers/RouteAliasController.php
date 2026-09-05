<?php

namespace App\Http\Controllers;

use App\Models\RouteAlias;
use App\Services\SeoService;
use Illuminate\Http\Request;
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

        SeoService::forStation($station);
        BuildStationProfileAction::sharePwaView($station);

        $props = (new BuildStationProfileAction)->handle($station, $request);

        return Inertia::render('front/StationDetail', $props);
    }
}
