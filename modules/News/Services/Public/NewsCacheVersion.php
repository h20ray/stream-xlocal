<?php

namespace Modules\News\Services\Public;

use Illuminate\Support\Facades\Cache;

/**
 * Per-station cache version for public newsroom output (RSS, sitemap,
 * station-page block). Bumping it makes every cached key of that station
 * miss, so readers see a change right after it is saved instead of after
 * the cache TTL runs out.
 */
class NewsCacheVersion
{
    public static function for(int $stationId): string
    {
        return (string) Cache::get(self::key($stationId), '0');
    }

    public static function bump(int $stationId): void
    {
        Cache::forever(self::key($stationId), (string) hrtime(true));
    }

    private static function key(int $stationId): string
    {
        return 'news:cache-version:'.$stationId;
    }
}
