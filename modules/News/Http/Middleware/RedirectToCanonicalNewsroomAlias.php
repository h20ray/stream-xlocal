<?php

namespace Modules\News\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\News\Services\Public\NewsroomUrls;
use Modules\Radio\Models\RadioStation;
use Symfony\Component\HttpFoundation\Response;

/**
 * A newsroom resolves by route alias, custom slug or slug, but has one
 * canonical alias (RadioStation::publicPath()). Requests through any other
 * alias get a 301 to the same path under the canonical one, so search
 * engines and shared links converge on a single URL.
 */
class RedirectToCanonicalNewsroomAlias
{
    public function __construct(private readonly NewsroomUrls $urls) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();
        $station = $route?->parameter('newsroomStation');

        if (! $route || ! $station instanceof RadioStation) {
            return $next($request);
        }

        $requested = (string) $route->originalParameter('newsroomStation');
        $canonical = $this->urls->parameters($station)['newsroomStation'];

        if ($requested === $canonical) {
            return $next($request);
        }

        $rest = explode('/', ltrim($request->getPathInfo(), '/'), 2)[1] ?? '';
        $query = $request->getQueryString();
        $target = '/'.$canonical.'/'.$rest.($query ? '?'.$query : '');

        return redirect($target, 301);
    }
}
