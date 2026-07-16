<?php

namespace App\Http\Controllers;

use App\Models\RouteAlias;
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

        if (! $alias) {
            abort(404);
        }

        $model = $alias->aliasable;

        if (! $model) {
            abort(404);
        }

        if ($model instanceof RadioStation) {
            if ($model->status !== 'published' || $model->visibility !== 'public') {
                abort(404);
            }

            $model->load(['metadataCache', 'activePromotions', 'galleryImages', 'taxonomies', 'category']);
            $model->loadCount('followers');

            $props = (new BuildStationProfileAction)->handle($model, $request);

            return Inertia::render('front/Stations/Show', $props);
        }

        abort(404);
    }
}
