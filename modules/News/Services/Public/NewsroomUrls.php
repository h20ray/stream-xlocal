<?php

namespace Modules\News\Services\Public;

use App\Services\SeoService;
use Modules\News\Services\NewsroomStationResolver;
use Modules\Radio\Models\RadioStation;

/**
 * Builds URLs for a station's public newsroom routes (news.*).
 *
 * Relative paths feed Inertia links; absolute URLs (canonical, RSS, sitemap)
 * are rooted at config('app.url') like the rest of the app's SEO output.
 * Route parameters are memoized per station because publicPath() may query
 * the station's promotions and route alias.
 */
class NewsroomUrls
{
    /**
     * @var array<int, array{newsroomStation: string, newsPath: string}>
     */
    private array $parameters = [];

    public function __construct(private readonly NewsroomStationResolver $resolver) {}

    /**
     * @return array{newsroomStation: string, newsPath: string}
     */
    public function parameters(RadioStation $station): array
    {
        return $this->parameters[$station->id] ??= $this->resolver->routeParameters($station);
    }

    /**
     * Relative path of a news.* route, e.g. path('show', $station, ['slug' => 'x']).
     *
     * @param  array<string, string|int>  $extra
     */
    public function path(string $name, RadioStation $station, array $extra = []): string
    {
        return route('news.'.$name, [...$this->parameters($station), ...$extra], false);
    }

    /**
     * Absolute canonical URL of a news.* route.
     *
     * @param  array<string, string|int>  $extra
     */
    public function absolute(string $name, RadioStation $station, array $extra = []): string
    {
        return SeoService::getAuthoritativeAppUrl().$this->path($name, $station, $extra);
    }
}
