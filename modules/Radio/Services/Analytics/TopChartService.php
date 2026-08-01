<?php

namespace Modules\Radio\Services\Analytics;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Modules\Radio\Models\RadioSongHistory;

class TopChartService
{
    public function __construct(
        protected TrackSanitizer $sanitizer,
        protected TrackLinkResolver $linkResolver,
    ) {}

    /**
     * Determine whether the Top Chart plugin is available.
     *
     * Requires both the admin runtime toggle AND the analytics plugin: the chart
     * is built entirely from analytics play-history, so it cannot work without it.
     */
    public static function isAvailable(): bool
    {
        try {
            $toggledOn = Setting::get('top_chart_plugin_enabled', 'false') === 'true';
        } catch (\Throwable) {
            // settings table not yet migrated
            $toggledOn = false;
        }

        return $toggledOn && (bool) config('radio.plugins.analytics', true);
    }

    /**
     * Build the site-wide Top Chart: the most-played songs across all stations
     * over the last 7 days, deduped by song, with rank movement vs the prior week.
     *
     * @return list<array{
     *     rank: int,
     *     title: string,
     *     artist: string,
     *     genre: string|null,
     *     artwork_url: string|null,
     *     play_count: int,
     *     movement: 'up'|'down'|'new'|'steady',
     *     movement_delta: int,
     *     preview_url: string|null,
     *     deep_links: array{spotify: string, apple_music: string, youtube_music: string}
     * }>
     */
    public function getChart(int $limit = 40): array
    {
        return Cache::remember("radio.top_chart.v1.{$limit}", now()->addHour(), function () use ($limit) {
            $current = $this->aggregateWindow(now()->subDays(7), null, $limit);
            $previous = $this->aggregateWindow(now()->subDays(14), now()->subDays(7), $limit);

            // Map previous-window ranking by song key for movement comparison.
            $previousRanks = [];
            foreach ($previous as $index => $item) {
                $previousRanks[$this->songKey($item['title'], $item['artist'])] = $index + 1;
            }

            // Sanitize first, then resolve every track's links in one batch so
            // cold-cache preview lookups fan out concurrently instead of serially.
            $rows = [];
            foreach ($current as $index => $item) {
                $sanitized = $this->sanitizer->sanitize($item['title'], $item['artist']);
                $rows[] = [
                    'rank' => $index + 1,
                    'title' => $sanitized['title'],
                    'artist' => $sanitized['artist'],
                    'genre' => $item['genre'],
                    'artwork_url' => $item['artwork_url'],
                    'play_count' => (int) $item['play_count'],
                    'previous_rank' => $previousRanks[$this->songKey($item['title'], $item['artist'])] ?? null,
                ];
            }

            $links = $this->linkResolver->resolveMany(array_map(
                fn (array $row) => ['title' => $row['title'], 'artist' => $row['artist']],
                $rows,
            ));

            $chart = [];
            foreach ($rows as $index => $row) {
                [$movement, $delta] = $this->resolveMovement($row['rank'], $row['previous_rank']);

                $chart[] = [
                    'rank' => $row['rank'],
                    'title' => $row['title'],
                    'artist' => $row['artist'],
                    'genre' => $row['genre'],
                    'artwork_url' => $row['artwork_url'],
                    'play_count' => $row['play_count'],
                    'movement' => $movement,
                    'movement_delta' => $delta,
                    'preview_url' => $links[$index]['preview_url'],
                    'deep_links' => $links[$index]['deep_links'],
                ];
            }

            return $chart;
        });
    }

    /**
     * Aggregate the most-played songs within a time window, deduped by song.
     *
     * @return list<array{title: string, artist: string, genre: string|null, artwork_url: string|null, play_count: int}>
     */
    protected function aggregateWindow(\DateTimeInterface $from, ?\DateTimeInterface $to, int $limit): array
    {
        $query = RadioSongHistory::where('content_type', 'song')
            ->where('played_at', '>=', $from);

        if ($to !== null) {
            $query->where('played_at', '<', $to);
        }

        $records = $query
            ->select('title', 'artist', DB::raw('MAX(genre) as genre'), DB::raw('MAX(artwork_url) as artwork_url'), DB::raw('count(*) as play_count'))
            ->groupBy('title', 'artist')
            ->orderBy('play_count', 'desc')
            ->orderBy('title')
            ->limit($limit)
            ->get();

        $result = [];
        foreach ($records as $item) {
            $result[] = [
                'title' => (string) $item->title,
                'artist' => (string) $item->artist,
                'genre' => $item->genre !== null ? (string) $item->genre : null,
                'artwork_url' => $item->artwork_url !== null ? (string) $item->artwork_url : null,
                'play_count' => (int) $item->play_count,
            ];
        }

        return $result;
    }

    /**
     * Resolve a movement label and delta from current vs previous rank.
     *
     * @return array{0: 'up'|'down'|'new'|'steady', 1: int}
     */
    protected function resolveMovement(int $currentRank, ?int $previousRank): array
    {
        if ($previousRank === null) {
            return ['new', 0];
        }

        $delta = $previousRank - $currentRank;

        return match (true) {
            $delta > 0 => ['up', $delta],
            $delta < 0 => ['down', abs($delta)],
            default => ['steady', 0],
        };
    }

    /**
     * Build a normalized key used to match the same song across windows.
     */
    protected function songKey(string $title, string $artist): string
    {
        return mb_strtolower(trim($artist).'|'.trim($title));
    }
}
