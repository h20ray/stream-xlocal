<?php

namespace Modules\News\Services\Public;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Modules\News\Models\NewsPost;
use Modules\News\Services\NewsroomSettings;
use Modules\Radio\Models\RadioStation;

/**
 * Per-station news sitemaps (/{alias}/{newsPath}/sitemap.xml) and their
 * entries in the main sitemap index.
 */
class NewsSitemapBuilder
{
    public function __construct(private readonly NewsPostPresenter $presenter) {}

    /**
     * Sitemap index entries, one per station whose newsroom is available.
     *
     * @return list<array{loc: string, lastmod: string}>
     */
    public function indexEntries(): array
    {
        $stations = RadioStation::public()
            ->whereHas('activePromotions', fn (Builder $query) => $query->where('type', 'premium'))
            ->with(['routeAlias', 'activePromotions'])
            ->orderBy('id')
            ->get()
            ->filter(fn (RadioStation $station): bool => NewsroomSettings::isAvailable($station));

        if ($stations->isEmpty()) {
            return [];
        }

        /** @var array<int, string|null> $latest */
        $latest = NewsPost::query()
            ->publiclyVisible()
            ->whereIn('station_id', $stations->modelKeys())
            ->groupBy('station_id')
            ->selectRaw('station_id, MAX(published_at) as latest_published_at')
            ->pluck('latest_published_at', 'station_id')
            ->all();

        $entries = [];
        foreach ($stations as $station) {
            $lastmod = isset($latest[$station->id]) ? Carbon::parse($latest[$station->id]) : $station->updated_at;

            $entries[] = [
                'loc' => $this->presenter->urls->absolute('sitemap', $station),
                'lastmod' => ($lastmod ?? now())->toAtomString(),
            ];
        }

        return $entries;
    }

    /**
     * The station's news sitemap: the newsroom index plus every public post.
     */
    public function build(RadioStation $station): string
    {
        $urls = $this->presenter->urls;
        $posts = NewsPost::query()
            ->forStation($station)
            ->publiclyVisible()
            ->orderByDesc('published_at')
            ->select(['id', 'station_id', 'title', 'slug', 'featured_image_url', 'published_at', 'updated_at'])
            ->lazy(500);

        $xml = '';
        $newest = null;

        foreach ($posts as $post) {
            $modified = NewsPostPresenter::modifiedAt($post);
            $newest ??= NewsPostPresenter::publishedAt($post);

            $xml .= '  <url>'.PHP_EOL;
            $xml .= '    <loc>'.$this->escape($urls->absolute('show', $station, ['slug' => $post->slug])).'</loc>'.PHP_EOL;
            $xml .= '    <lastmod>'.($modified ?? now())->toAtomString().'</lastmod>'.PHP_EOL;

            if ($image = $this->presenter->imageUrl($post)) {
                $xml .= '    <image:image>'.PHP_EOL;
                $xml .= '      <image:loc>'.$this->escape($image).'</image:loc>'.PHP_EOL;
                $xml .= '      <image:title>'.$this->escape($post->title).'</image:title>'.PHP_EOL;
                $xml .= '    </image:image>'.PHP_EOL;
            }

            $xml .= '  </url>'.PHP_EOL;
        }

        $header = '<?xml version="1.0" encoding="UTF-8"?>'.PHP_EOL;
        $header .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">'.PHP_EOL;
        $header .= '  <url>'.PHP_EOL;
        $header .= '    <loc>'.$this->escape($urls->absolute('index', $station)).'</loc>'.PHP_EOL;
        $header .= '    <lastmod>'.($newest ?? now())->toAtomString().'</lastmod>'.PHP_EOL;
        $header .= '    <changefreq>hourly</changefreq>'.PHP_EOL;
        $header .= '  </url>'.PHP_EOL;

        return $header.$xml.'</urlset>';
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
