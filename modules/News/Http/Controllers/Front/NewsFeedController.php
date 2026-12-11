<?php

namespace Modules\News\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Modules\News\Services\Public\NewsCacheVersion;
use Modules\News\Services\Public\NewsFeedBuilder;
use Modules\News\Services\Public\NewsroomUrls;
use Modules\Radio\Models\RadioStation;

/**
 * RSS 2.0 feed: /{alias}/{newsPath}/rss.xml (latest 30 posts, cached 10 min).
 */
class NewsFeedController extends Controller
{
    public const CACHE_SECONDS = 600;

    public function __construct(
        private readonly NewsFeedBuilder $builder,
        private readonly NewsroomUrls $urls,
    ) {}

    public function __invoke(Request $request, RadioStation $newsroomStation): Response
    {
        $key = 'news:rss:'.$newsroomStation->id.':'.NewsCacheVersion::for($newsroomStation->id).':'.md5(implode('/', $this->urls->parameters($newsroomStation)));
        $xml = Cache::remember($key, self::CACHE_SECONDS, fn (): string => $this->builder->build($newsroomStation));

        $response = response($xml, 200, ['Content-Type' => 'application/rss+xml; charset=utf-8']);
        $response->setEtag(md5($xml));
        $response->setPublic();
        $response->setMaxAge(self::CACHE_SECONDS);
        $response->isNotModified($request);

        return $response;
    }
}
