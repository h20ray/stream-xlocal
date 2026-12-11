<?php

namespace Modules\News\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Modules\News\Services\Public\NewsCacheVersion;
use Modules\News\Services\Public\NewsroomUrls;
use Modules\News\Services\Public\NewsSitemapBuilder;
use Modules\Radio\Models\RadioStation;

/**
 * Per-station news sitemap: /{alias}/{newsPath}/sitemap.xml, listed in the
 * main /sitemap.xml index.
 */
class NewsSitemapController extends Controller
{
    public const CACHE_SECONDS = 1800;

    public function __construct(
        private readonly NewsSitemapBuilder $builder,
        private readonly NewsroomUrls $urls,
    ) {}

    public function __invoke(RadioStation $newsroomStation): Response
    {
        $key = 'news:sitemap:'.$newsroomStation->id.':'.NewsCacheVersion::for($newsroomStation->id).':'.md5(implode('/', $this->urls->parameters($newsroomStation)));
        $xml = Cache::remember($key, self::CACHE_SECONDS, fn (): string => $this->builder->build($newsroomStation));

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=utf-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
