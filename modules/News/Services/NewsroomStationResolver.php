<?php

namespace Modules\News\Services;

use App\Models\RouteAlias;
use Modules\Radio\Models\RadioStation;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Single place that turns the public "/{alias}/{newsPath}" URL prefix into a
 * station, and a station back into those route parameters.
 *
 * Lookup order mirrors RouteAliasController / RadioStation::publicPath():
 * route_aliases.alias, then custom_slug, then slug. A station only resolves
 * when it is published + public, premium, has the newsroom enabled, and the
 * requested path equals its configured newsroom path.
 */
class NewsroomStationResolver
{
    /**
     * Route-parameter pattern for the station alias segment.
     */
    public const ALIAS_PATTERN = '[A-Za-z0-9][A-Za-z0-9_\-.]*';

    /**
     * Find the station whose newsroom lives at /{alias}/{newsPath}, or null.
     */
    public function find(string $alias, string $newsPath): ?RadioStation
    {
        $station = $this->findStationByAlias($alias);

        if (! $station || $station->status !== 'published' || $station->visibility !== 'public') {
            return null;
        }

        if (! NewsroomSettings::isAvailable($station)) {
            return null;
        }

        return NewsroomSettings::forStation($station)->path === $newsPath ? $station : null;
    }

    /**
     * Same as find(), but throws a 404 when nothing matches.
     *
     * @throws NotFoundHttpException
     */
    public function resolve(string $alias, string $newsPath): RadioStation
    {
        $station = $this->find($alias, $newsPath);

        if (! $station) {
            abort(404);
        }

        return $station;
    }

    /**
     * Route parameters for the station's public newsroom routes (news.*).
     *
     * @return array{newsroomStation: string, newsPath: string}
     */
    public function routeParameters(RadioStation $station): array
    {
        return [
            'newsroomStation' => ltrim($station->publicPath(), '/'),
            'newsPath' => NewsroomSettings::forStation($station)->path,
        ];
    }

    private function findStationByAlias(string $alias): ?RadioStation
    {
        $routeAlias = RouteAlias::query()->where('alias', $alias)->first();

        if ($routeAlias) {
            $model = $routeAlias->aliasable;

            return $model instanceof RadioStation ? $model : null;
        }

        return RadioStation::query()->where('custom_slug', $alias)->first()
            ?? RadioStation::query()->where('slug', $alias)->first();
    }
}
