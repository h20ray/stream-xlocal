<?php

namespace Modules\Radio\Services\Analytics;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Modules\Radio\Models\RadioSongHistory;
use Modules\Radio\Services\Artwork\ArtworkResolverManager;
use Modules\Radio\Services\Artwork\ArtworkStorageService;

class TopChartService
{
    public function __construct(
        protected TrackSanitizer $sanitizer,
        protected TrackLinkResolver $linkResolver,
        protected ItunesTrackLookup $lookup,
        protected ArtworkStorageService $artworkStorage,
        protected ?ArtworkResolverManager $artworkResolverManager = null,
    ) {
        $this->artworkResolverManager ??= app(ArtworkResolverManager::class);
    }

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
     * The cache keys that can hold a built chart, keyed by limit.
     *
     * The public controller renders a single chart at the default limit today,
     * but keep the full set flushed so a future Top 20/50/100 widget stays in
     * sync instead of silently serving stale rankings.
     *
     * @return list<int>
     */
    public static function cacheableLimits(): array
    {
        return [20, 40, 50, 100];
    }

    public static function liveCacheKey(int $limit = 40): string
    {
        return "radio.top_chart.v2.{$limit}";
    }

    public static function staleCacheKey(int $limit = 40): string
    {
        return "radio.top_chart.v2.stale.{$limit}";
    }

    /**
     * Forget every cached chart ranking.
     *
     * Single source of truth for invalidation — call this after any analytics
     * mutation (re-categorization, track merge, etc.) so movement comparisons
     * never mix sanitization rule sets across cache generations.
     */
    public static function flushCache(): void
    {
        foreach (self::cacheableLimits() as $limit) {
            Cache::forget(self::liveCacheKey($limit));
            Cache::forget(self::staleCacheKey($limit));
        }
    }

    /**
     * Retrieve the currently cached chart without triggering a fresh build.
     * Checks the live 1-hour cache first, falling back to the 24-hour stale cache.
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
     * }>|null
     */
    public function getCachedChart(int $limit = 40): ?array
    {
        $live = Cache::get(self::liveCacheKey($limit));
        if (is_array($live) && $live !== []) {
            /** @var list<array{rank: int, title: string, artist: string, genre: string|null, artwork_url: string|null, play_count: int, movement: 'up'|'down'|'new'|'steady', movement_delta: int, preview_url: string|null, deep_links: array{spotify: string, apple_music: string, youtube_music: string}}> $live */
            return $live;
        }

        $stale = Cache::get(self::staleCacheKey($limit));
        if (is_array($stale) && $stale !== []) {
            $this->triggerAsyncWarm($limit);

            /** @var list<array{rank: int, title: string, artist: string, genre: string|null, artwork_url: string|null, play_count: int, movement: 'up'|'down'|'new'|'steady', movement_delta: int, preview_url: string|null, deep_links: array{spotify: string, apple_music: string, youtube_music: string}}> $stale */
            return $stale;
        }

        return null;
    }

    /**
     * Proactively build and warm the chart cache in the background.
     * Writes to both the 1-hour live cache and 24-hour stale cache.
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
    public function warmCache(int $limit = 40, bool $force = false): array
    {
        if (! $force) {
            $existing = Cache::get(self::liveCacheKey($limit));
            if (is_array($existing) && $existing !== []) {
                /** @var list<array{rank: int, title: string, artist: string, genre: string|null, artwork_url: string|null, play_count: int, movement: 'up'|'down'|'new'|'steady', movement_delta: int, preview_url: string|null, deep_links: array{spotify: string, apple_music: string, youtube_music: string}}> $existing */
                return $existing;
            }
        }

        $chart = $this->buildChart($limit);

        Cache::put(self::liveCacheKey($limit), $chart, now()->addHour());
        Cache::put(self::staleCacheKey($limit), $chart, now()->addHours(24));

        return $chart;
    }

    /**
     * Build or retrieve the site-wide Top Chart with Stale-While-Revalidate support.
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
        // 1. Live Cache Hit (0ms)
        $live = Cache::get(self::liveCacheKey($limit));
        if (is_array($live) && $live !== []) {
            /** @var list<array{rank: int, title: string, artist: string, genre: string|null, artwork_url: string|null, play_count: int, movement: 'up'|'down'|'new'|'steady', movement_delta: int, preview_url: string|null, deep_links: array{spotify: string, apple_music: string, youtube_music: string}}> $live */
            return $live;
        }

        // 2. Stale-While-Revalidate: return stale cache instantly & trigger background warm
        $stale = Cache::get(self::staleCacheKey($limit));
        if (is_array($stale) && $stale !== []) {
            $this->triggerAsyncWarm($limit);

            /** @var list<array{rank: int, title: string, artist: string, genre: string|null, artwork_url: string|null, play_count: int, movement: 'up'|'down'|'new'|'steady', movement_delta: int, preview_url: string|null, deep_links: array{spotify: string, apple_music: string, youtube_music: string}}> $stale */
            return $stale;
        }

        // 3. Cold build fallback — guard with cache lock to prevent stampedes
        $lock = Cache::lock("radio.top_chart.warm_lock.{$limit}", 60);
        if ($lock->get()) {
            try {
                // Re-check live cache in case another request just populated it
                $fresh = Cache::get(self::liveCacheKey($limit));
                if (is_array($fresh) && $fresh !== []) {
                    /** @var list<array{rank: int, title: string, artist: string, genre: string|null, artwork_url: string|null, play_count: int, movement: 'up'|'down'|'new'|'steady', movement_delta: int, preview_url: string|null, deep_links: array{spotify: string, apple_music: string, youtube_music: string}}> $fresh */
                    return $fresh;
                }

                return $this->warmCache($limit, true);
            } finally {
                $lock->release();
            }
        }

        // Another worker is already building the cold chart; return stale or empty rather than stampeding.
        $fallback = Cache::get(self::liveCacheKey($limit)) ?? Cache::get(self::staleCacheKey($limit));

        if (is_array($fallback)) {
            /** @var list<array{rank: int, title: string, artist: string, genre: string|null, artwork_url: string|null, play_count: int, movement: 'up'|'down'|'new'|'steady', movement_delta: int, preview_url: string|null, deep_links: array{spotify: string, apple_music: string, youtube_music: string}}> $list */
            $list = array_values($fallback);

            return $list;
        }

        return [];
    }

    /**
     * Trigger opportunistic background warming if lock acquired.
     */
    protected function triggerAsyncWarm(int $limit = 40): void
    {
        try {
            $lock = Cache::lock("radio.top_chart.warm_lock.{$limit}", 60);
            if ($lock->get()) {
                dispatch(function () use ($limit, $lock) {
                    try {
                        app(TopChartService::class)->warmCache($limit, true);
                    } finally {
                        $lock->release();
                    }
                })->afterResponse();
            }
        } catch (\Throwable) {
            // fail-silent
        }
    }

    /**
     * Build the site-wide Top Chart fresh from database and external lookup.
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
    public function buildChart(int $limit = 40): array
    {
        // Over-sample candidate pool from database so that after filtering out
        // unverified or low-confidence tracks, the final chart still fulfills $limit.
        $candidateLimit = max($limit * 2, 80);
        $current = $this->aggregateWindow(now()->subDays(7), null, $candidateLimit);
        $previous = $this->aggregateWindow(now()->subDays(14), now()->subDays(7), $candidateLimit);

        // Map previous-window ranking by sanitized song key for movement comparison.
        $previousAgg = [];
        foreach ($previous as $item) {
            $sanitizedPrev = $this->sanitizer->sanitize($item['title'], $item['artist']);
            $key = $this->songKey($sanitizedPrev['title'], $sanitizedPrev['artist']);
            $previousAgg[$key] = ($previousAgg[$key] ?? 0) + (int) $item['play_count'];
        }
        arsort($previousAgg);
        $previousRanks = [];
        $pRank = 1;
        foreach ($previousAgg as $key => $count) {
            $previousRanks[$key] = $pRank++;
        }

        // Sanitize first and merge any variants sharing the same sanitized song key,
        // summing up their play counts so different station formats for the same track
        // consolidate into one chart entry.
        $candidateMap = [];
        foreach ($current as $item) {
            $sanitized = $this->sanitizer->sanitize($item['title'], $item['artist']);
            $key = $this->songKey($sanitized['title'], $sanitized['artist']);

            if (isset($candidateMap[$key])) {
                $candidateMap[$key]['play_count'] += (int) $item['play_count'];
                if (empty($candidateMap[$key]['artwork_url']) && ! empty($item['artwork_url'])) {
                    $candidateMap[$key]['artwork_url'] = $item['artwork_url'];
                }
                if (empty($candidateMap[$key]['genre']) && ! empty($item['genre'])) {
                    $candidateMap[$key]['genre'] = $item['genre'];
                }
            } else {
                $candidateMap[$key] = [
                    'title' => $sanitized['title'],
                    'artist' => $sanitized['artist'],
                    'genre' => $item['genre'],
                    'artwork_url' => $item['artwork_url'],
                    'play_count' => (int) $item['play_count'],
                    'previous_rank' => $previousRanks[$key] ?? null,
                ];
            }
        }

        usort($candidateMap, fn ($a, $b) => $b['play_count'] <=> $a['play_count'] ?: strcmp($a['title'], $b['title']));
        $candidateRows = $candidateMap;

        $candidateTracks = array_map(
            fn (array $row) => ['title' => $row['title'], 'artist' => $row['artist']],
            $candidateRows,
        );

        // One pooled iTunes lookup feeds artwork resolution, link resolver, and
        // the high-confidence verification gate.
        $lookupResults = $this->lookup->lookupMany($candidateTracks);

        // Gate: Require High Confidence Apple Music match (score >= 1000)
        $verifiedRows = [];
        $verifiedLookupResults = [];
        $verifiedTracks = [];

        foreach ($candidateRows as $index => $row) {
            $lookupResult = $lookupResults[$index] ?? null;

            if (! $this->lookup->isHighConfidence($lookupResult)) {
                continue;
            }

            $verifiedRows[] = $row;
            $verifiedLookupResults[] = $lookupResult;
            $verifiedTracks[] = $candidateTracks[$index];

            if (count($verifiedRows) >= $limit) {
                break;
            }
        }

        // Fallback: If no candidates met High Confidence (e.g. external iTunes service
        // outage, rate-limited, or offline test environment), fall back to top candidates
        // using brand icon fallback so the public page never crashes with an empty chart.
        if ($verifiedRows === [] && $candidateRows !== []) {
            $verifiedRows = array_slice($candidateRows, 0, $limit);
            $verifiedLookupResults = array_slice($lookupResults, 0, $limit);
            $verifiedTracks = array_slice($candidateTracks, 0, $limit);
        }

        // Adopt verified clean title & artist from Apple Music/iTunes for verified tracks
        // while preserving version type alignment, then sanitize final presentation.
        $finalTracks = [];
        foreach ($verifiedRows as $index => $row) {
            $lookupResult = $verifiedLookupResults[$index] ?? null;
            $finalTitle = $row['title'];
            $finalArtist = $row['artist'];

            if (is_array($lookupResult)) {
                if (! empty($lookupResult['trackName'])) {
                    $candidateTitle = (string) $lookupResult['trackName'];
                    if ($this->sanitizer->detectVersionType($candidateTitle) === $this->sanitizer->detectVersionType($row['title'])) {
                        $finalTitle = $this->sanitizer->formatCasing($candidateTitle);
                    }
                }

                if (! empty($lookupResult['artistName'])) {
                    $finalArtist = $this->sanitizer->formatCasing((string) $lookupResult['artistName']);
                }
            }

            $sanitizedFinal = $this->sanitizer->sanitize($finalTitle, $finalArtist);
            $finalTracks[] = [
                'title' => $sanitizedFinal['title'],
                'artist' => $sanitizedFinal['artist'],
            ];

            if (is_array($lookupResult)) {
                $this->lookup->remember($sanitizedFinal['title'], $sanitizedFinal['artist'], $lookupResult);
            }
        }

        $fallbackArtworks = array_map(fn (array $row) => $row['artwork_url'] ?? null, $verifiedRows);
        $artworks = $this->resolveArtworkMany($verifiedLookupResults, $fallbackArtworks, $finalTracks);
        $links = $this->linkResolver->resolveManyFromResults($finalTracks, $verifiedLookupResults);

        $chart = [];
        foreach ($verifiedRows as $index => $row) {
            $rank = $index + 1;
            [$movement, $delta] = $this->resolveMovement($rank, $row['previous_rank']);

            // Fill a missing DB genre from the iTunes lookup when available.
            $genre = $row['genre'];
            $lookupResult = $verifiedLookupResults[$index] ?? null;
            if ($genre === null && is_array($lookupResult) && ! empty($lookupResult['primaryGenreName'])) {
                $genre = (string) $lookupResult['primaryGenreName'];
            }

            $chart[] = [
                'rank' => $rank,
                'title' => $finalTracks[$index]['title'],
                'artist' => $finalTracks[$index]['artist'],
                'genre' => $genre,
                'artwork_url' => $artworks[$index] ?? $this->brandFallback(),
                'play_count' => $row['play_count'],
                'movement' => $movement,
                'movement_delta' => $delta,
                'preview_url' => $links[$index]['preview_url'],
                'deep_links' => $links[$index]['deep_links'],
            ];
        }

        return $chart;
    }

    /**
     * Aggregate the most-played songs within a time window, deduped by song.
     *
     * Rows are grouped by their canonical radio_tracks.track_id when present so
     * two spelling variants of the same song (e.g. "Raisa [+] Ahmad Dhani" vs
     * "Raisa & Ahmad Dhani", or an original vs a named remix) merge into one
     * chart row exactly as the canonical resolver merged them, and the
     * canonical title/artist/genre win the display. Songs recorded before
     * canonical tracking (track_id is null) fall back to grouping by their raw
     * title and artist text.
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

        // Canonical rows group by track_id (canonical text wins the display);
        // track_id-less legacy rows group by their raw (title, artist) pair.
        // Exclude any canonical tracks marked as is_chart_excluded.
        $records = $query
            ->leftJoin('radio_tracks', 'radio_tracks.id', '=', 'radio_song_history.track_id')
            ->where(function ($q) {
                $q->whereNull('radio_tracks.is_chart_excluded')
                    ->orWhere('radio_tracks.is_chart_excluded', false);
            })
            ->select(
                DB::raw('COALESCE(MAX(radio_tracks.canonical_title), MAX(radio_song_history.title)) as title'),
                DB::raw('COALESCE(MAX(radio_tracks.canonical_artist), MAX(radio_song_history.artist)) as artist'),
                DB::raw('COALESCE(MAX(radio_tracks.genre), MAX(radio_song_history.genre)) as genre'),
                DB::raw('MAX(radio_song_history.artwork_url) as artwork_url'),
                DB::raw('count(*) as play_count'),
            )
            ->groupBy(DB::raw('COALESCE(radio_song_history.track_id, radio_song_history.title), COALESCE(radio_song_history.track_id, radio_song_history.artist)'))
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
     * Resolve album art for multiple tracks concurrently.
     *
     * iTunes Search API results (already fetched by the caller's pooled lookup)
     * are upgraded to 600×600, downloaded concurrently, and stored locally so
     * charts never hot-link an external CDN. Falls back to pre-stored artwork
     * or the multi-strategy iTunes resolver if available.
     *
     * @param  array<int, array<string, mixed>|null>  $results  Keyed by original track index.
     * @param  array<int, string|null>  $fallbackArtworks  Artwork URLs already recorded in song history.
     * @param  list<array{title: string, artist: string}>  $tracks  Track details for multi-strategy fallback.
     * @return array<int, string>
     */
    public function resolveArtworkMany(array $results, array $fallbackArtworks = [], array $tracks = []): array
    {
        $artworks = [];
        $remoteUrlsToDownload = [];
        $resolver = null;

        foreach ($results as $index => $result) {
            if (is_array($result) && ! empty($result['artworkUrl100'])) {
                $remoteUrlsToDownload[$index] = $this->lookup->upgradeArtworkUrl((string) $result['artworkUrl100']);
            } elseif (! empty($fallbackArtworks[$index]) && ! str_contains((string) $fallbackArtworks[$index], 'album_art.')) {
                $fallback = (string) $fallbackArtworks[$index];
                if (str_starts_with($fallback, 'http://') || str_starts_with($fallback, 'https://')) {
                    $remoteUrlsToDownload[$index] = $fallback;
                } else {
                    $artworks[$index] = $fallback;
                }
            } elseif (! empty($tracks[$index]['title']) && ! empty($tracks[$index]['artist']) && trim($tracks[$index]['title']) !== '' && trim($tracks[$index]['artist']) !== '') {
                try {
                    $resolver ??= $this->artworkResolverManager?->driver('itunes');
                    $resolved = $resolver?->resolve($tracks[$index]['title'], $tracks[$index]['artist']);
                    if (! empty($resolved) && ! str_contains($resolved, 'album_art.')) {
                        if (str_starts_with($resolved, 'http://') || str_starts_with($resolved, 'https://')) {
                            $remoteUrlsToDownload[$index] = $resolved;
                        } else {
                            $artworks[$index] = $resolved;
                        }
                    } else {
                        $artworks[$index] = $this->brandFallback();
                    }
                } catch (\Throwable) {
                    $artworks[$index] = $this->brandFallback();
                }
            } else {
                $artworks[$index] = $this->brandFallback();
            }
        }

        if ($remoteUrlsToDownload !== []) {
            $stored = $this->artworkStorage->storeMany($remoteUrlsToDownload);

            foreach ($remoteUrlsToDownload as $index => $remoteUrl) {
                $artworks[$index] = $stored[$index] ?? $remoteUrl;
            }
        }

        // Every track gets a non-null artwork_url; keys are sequential ints.
        ksort($artworks);

        return $artworks;
    }

    /**
     * The app's brand icon, used when no iTunes artwork can be resolved.
     */
    protected function brandFallback(): ?string
    {
        try {
            return Setting::get('site_icon') ?: Setting::get('pwa_icon');
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Build a normalized key used to match the same song across windows.
     */
    protected function songKey(string $title, string $artist): string
    {
        return mb_strtolower(trim($artist).'|'.trim($title));
    }
}
