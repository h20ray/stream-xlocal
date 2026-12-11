<?php

namespace Modules\News\Services\Public;

use Illuminate\Support\Facades\Cache;
use Modules\News\Services\NewsroomSettings;
use Modules\Radio\Models\RadioStation;

/**
 * The "Berita terbaru" block on a station's public profile page.
 */
class StationLatestNews
{
    public const LIMIT = 4;

    public const CACHE_SECONDS = 300;

    public function __construct(private readonly NewsPostPresenter $presenter) {}

    /**
     * Latest public posts and the newsroom link, or null when the station has
     * no available newsroom. Cached briefly; the TTL also lets scheduled
     * posts appear soon after their publish time.
     *
     * @return array{index_url: string, posts: list<array<string, mixed>>}|null
     */
    public function forStation(RadioStation $station): ?array
    {
        if (! NewsroomSettings::isAvailable($station)) {
            return null;
        }

        $parameters = $this->presenter->urls->parameters($station);
        $key = 'news:station-latest:'.$station->id.':'.NewsCacheVersion::for($station->id).':'.md5(implode('/', $parameters));

        return Cache::remember($key, self::CACHE_SECONDS, fn (): array => [
            'index_url' => $this->presenter->urls->path('index', $station),
            'posts' => $this->presenter->cards(
                PublicNewsQuery::for($station)->limit(self::LIMIT)->get(),
                $station,
            ),
        ]);
    }
}
