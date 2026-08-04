<?php

namespace Modules\Radio\Services\Artwork;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Modules\Radio\Contracts\ArtworkResolverContract;
use Modules\Radio\Services\Analytics\ItunesTrackLookup;

/**
 * Resolves album art from the iTunes Search API.
 *
 * Resolution pipeline:
 *
 *   1. Multi-strategy search loop
 *      Builds 8+ query variants (via ArtworkSearchStrategyBuilder), tries
 *      each one. Each query result is cached for 30 days so repeat syncs
 *      are free. Results are validated by ArtistMatcher + TrackMatcher
 *      (scored matching) before being accepted.
 *
 *   2. Artist-lookup fallback
 *      When no song query matches, searches iTunes for the artist by name,
 *      fetches up to 200 of their songs, and scans for a track match.
 *      Handles artists that don't appear in song-entity searches.
 *
 *   3. Fail-silent
 *      Returns null rather than throwing. MetadataService already wraps
 *      this in a try/catch, but we handle internally to keep the logic clean.
 */
class ItunesArtworkResolver implements ArtworkResolverContract
{
    /** Minimum combined artist+track score to accept a result. */
    private const MIN_SCORE = 15;

    /** Number of song results to request per search query. */
    private const SONG_SEARCH_LIMIT = 10;

    /** Number of artist results to request in the fallback lookup. */
    private const ARTIST_SEARCH_LIMIT = 20;

    /** Number of songs to fetch per artist in the fallback lookup. */
    private const ARTIST_SONG_LIMIT = 200;

    public function __construct(
        private readonly ArtworkSearchStrategyBuilder $strategyBuilder,
        private readonly ArtistMatcher $artistMatcher,
        private readonly TrackMatcher $trackMatcher,
        private readonly ArtworkStorageService $storage,
        private readonly ItunesTrackLookup $trackLookup,
    ) {}

    /**
     * Resolve album art for the given track + artist.
     *
     * Returns a 600×600 iTunes CDN URL, or null when no artwork is found.
     */
    public function resolve(string $title, string $artist): ?string
    {
        if (empty(trim($title)) && empty(trim($artist))) {
            return null;
        }

        if ($this->isNonMusicTrack($title, $artist)) {
            return null;
        }

        // Fast path: the shared iTunes lookup cache (fed by the chart and
        // preview pipelines) already resolved this track — reuse it instead of
        // re-running the scored multi-strategy loop.
        $shared = $this->trackLookup->lookup($title, $artist);
        if (is_array($shared) && ! empty($shared['artworkUrl100'])) {
            $url = $this->localise($this->trackLookup->upgradeArtworkUrl((string) $shared['artworkUrl100']));

            if ($url !== null) {
                return $url;
            }
        }

        $strategy = $this->strategyBuilder->build($artist, $title);
        $ttl = (int) config('radio.artwork.itunes_cache_ttl', 2592000); // 30 days

        // ── Stage 1: multi-strategy song search ──────────────────────────
        $result = $this->searchStrategiesLoop(
            $strategy['search_terms'],
            $artist,
            $strategy['clean_artist'],
            $strategy['clean_track'],
            $strategy['artist_variants'],
            $strategy['track_variants'],
            $ttl,
        );

        if ($result !== null) {
            return $result;
        }

        // ── Stage 2: artist-lookup fallback ──────────────────────────────
        return $this->artistLookupFallback(
            $strategy['clean_artist'],
            $strategy['clean_track'],
            $artist,
            $title,
            $strategy['artist_variants'],
            $strategy['track_variants'],
            $ttl,
        );
    }

    private function isNonMusicTrack(string $title, string $artist): bool
    {
        $combined = mb_strtolower($title.' '.$artist);
        $nonMusicTokens = ['spot promo', 'jingle', 'station id', 'commercial', 'advertisement', 'talk show', 'news update', 'offline', 'unknown'];

        foreach ($nonMusicTokens as $token) {
            if (str_contains($combined, $token)) {
                return true;
            }
        }

        return false;
    }

    // ── Stage 1 ───────────────────────────────────────────────────────────────

    /**
     * Iterate through search terms, querying iTunes and scoring results.
     *
     * @param  array<int, string>  $searchTerms
     * @param  array<int, string>  $artistVariants
     * @param  array<int, string>  $trackVariants
     */
    private function searchStrategiesLoop(
        array $searchTerms,
        string $originalArtist,
        string $cleanArtist,
        string $cleanTrack,
        array $artistVariants,
        array $trackVariants,
        int $ttl,
    ): ?string {
        foreach ($searchTerms as $term) {
            if (empty($term)) {
                continue;
            }

            $cacheKey = 'itunes_artwork:'.md5($term);
            $cached = Cache::get($cacheKey);

            // Non-null cache hit: '' means "tried and failed", non-empty = URL.
            if ($cached !== null) {
                return $cached !== '' ? $cached : null;
            }

            try {
                $results = $this->searchSongs($term, self::SONG_SEARCH_LIMIT);

                if (empty($results)) {
                    Cache::put($cacheKey, '', $ttl);

                    continue;
                }

                $best = $this->findBestMatch(
                    $results,
                    $originalArtist,
                    $cleanArtist,
                    $cleanTrack,
                    $artistVariants,
                    $trackVariants,
                );

                if ($best !== null) {
                    // Feed the shared lookup cache so future chart/preview
                    // builds reuse this scored match instead of re-querying.
                    // Consumers call lookup($title, $artist) with the cleaned
                    // values, and cacheKey() is md5(artist:title) — pass them in
                    // that exact order or the seeded entry is never found.
                    $this->trackLookup->remember($cleanTrack, $cleanArtist, $best);

                    $url = $this->localise($best['artworkUrl100'] ?? '');

                    if ($url) {
                        Cache::put($cacheKey, $url, $ttl);

                        return $url;
                    }
                }

                Cache::put($cacheKey, '', $ttl);
            } catch (\Throwable $e) {
                Log::warning('[ItunesArtworkResolver] Song search error', [
                    'term' => $term,
                    'error' => $e->getMessage(),
                ]);
                // Don't cache errors — allow retry on next sync cycle
            }
        }

        return null;
    }

    /**
     * Score all results and return the best match above MIN_SCORE.
     *
     * @param  array<int, array<string, mixed>>  $results
     * @param  array<int, string>  $artistVariants
     * @param  array<int, string>  $trackVariants
     * @return array<string, mixed>|null
     */
    private function findBestMatch(
        array $results,
        string $originalArtist,
        string $cleanArtist,
        string $cleanTrack,
        array $artistVariants,
        array $trackVariants,
    ): ?array {
        $bestScore = 0;
        $bestMatch = null;
        $artistsToTry = $artistVariants ?: [$cleanArtist];
        $tracksToTry = $trackVariants ?: [$cleanTrack];

        foreach ($results as $result) {
            $resultArtist = $result['artistName'] ?? '';
            $resultTrack = $result['trackName'] ?? '';
            $score = 0;

            // Artist must match (if we have an artist to match against)
            if (! empty($cleanArtist)) {
                $artistMatch = null;

                foreach ($artistsToTry as $a) {
                    $m = $this->artistMatcher->match($a, $resultArtist, $originalArtist);

                    if ($m['match']) {
                        $artistMatch = $m;
                        break;
                    }
                }

                if ($artistMatch === null || ! $artistMatch['match']) {
                    continue;
                }

                $score += $artistMatch['score'];
            }

            // Track must also match
            $trackMatch = null;

            foreach ($tracksToTry as $t) {
                $m = $this->trackMatcher->match($t, $resultTrack);

                if ($m['match']) {
                    $trackMatch = $m;
                    break;
                }
            }

            if ($trackMatch === null || ! $trackMatch['match']) {
                continue;
            }

            $score += $trackMatch['score'];

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestMatch = $result;
            }
        }

        // Minimum score threshold: artist-only search has lower bar (track scoring absent)
        $minRequired = empty($cleanArtist) ? 10 : self::MIN_SCORE;

        return $bestScore >= $minRequired ? $bestMatch : null;
    }

    // ── Stage 2 ───────────────────────────────────────────────────────────────

    /**
     * Artist-lookup fallback: search by artist entity, fetch their songs,
     * then scan for a track match.
     *
     * @param  array<int, string>  $artistVariants
     * @param  array<int, string>  $trackVariants
     */
    private function artistLookupFallback(
        string $cleanArtist,
        string $cleanTrack,
        string $originalArtist,
        string $originalTrack,
        array $artistVariants,
        array $trackVariants,
        int $ttl,
    ): ?string {
        if (empty($cleanArtist)) {
            return null;
        }

        foreach ($artistVariants as $artistTerm) {
            $cacheKey = 'itunes_artwork_artist_lookup:'.md5("{$artistTerm}|{$cleanTrack}");
            $cached = Cache::get($cacheKey);

            if ($cached !== null) {
                return $cached !== '' ? $cached : null;
            }

            try {
                $artistResults = $this->searchArtists($artistTerm, self::ARTIST_SEARCH_LIMIT);

                if (empty($artistResults)) {
                    Cache::put($cacheKey, '', $ttl);

                    continue;
                }

                $candidates = $this->artistMatcher->findCandidates($artistTerm, $artistResults);

                foreach ($candidates as $candidate) {
                    $artistId = $candidate['result']['artistId'] ?? null;

                    if (! $artistId) {
                        continue;
                    }

                    $songs = $this->lookupSongsByArtistId((int) $artistId, self::ARTIST_SONG_LIMIT);

                    foreach ($songs as $song) {
                        $resultTrack = $song['trackName'] ?? '';

                        if (empty($resultTrack)) {
                            continue;
                        }

                        $tracksToTry = $trackVariants ?: [$cleanTrack];

                        foreach ($tracksToTry as $t) {
                            if (! $this->trackMatcher->matchSimple($t, $resultTrack)) {
                                continue;
                            }

                            $url = $this->localise($song['artworkUrl30'] ?? '');

                            if (! $url) {
                                break;
                            }

                            Cache::put($cacheKey, $url, $ttl);

                            return $url;
                        }
                    }
                }

                Cache::put($cacheKey, '', $ttl);
            } catch (\Throwable $e) {
                Log::warning('[ItunesArtworkResolver] Artist lookup error', [
                    'artist' => $originalArtist,
                    'track' => $originalTrack,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return null;
    }

    // ── iTunes HTTP helpers ───────────────────────────────────────────────────

    /**
     * @return array<int, array<string, mixed>>
     */
    private function searchSongs(string $term, int $limit): array
    {
        return $this->itunesGet('https://itunes.apple.com/search', [
            'term' => $term,
            'media' => 'music',
            'entity' => 'song',
            'limit' => $limit,
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function searchArtists(string $term, int $limit): array
    {
        return $this->itunesGet('https://itunes.apple.com/search', [
            'term' => $term,
            'media' => 'music',
            'entity' => 'musicArtist',
            'limit' => $limit,
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function lookupSongsByArtistId(int $artistId, int $limit): array
    {
        return $this->itunesGet('https://itunes.apple.com/lookup', [
            'id' => $artistId,
            'entity' => 'song',
            'limit' => $limit,
        ]);
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<int, array<string, mixed>>
     */
    private function itunesGet(string $url, array $params): array
    {
        $response = Http::connectTimeout(2)
            ->timeout(3)
            ->get($url, $params);

        if (! $response->successful()) {
            return [];
        }

        return $response->json('results') ?? [];
    }

    /**
     * Upgrade the URL to 600×600, then download and store it locally.
     *
     * Returns the local URL on success, the remote URL as a fallback if
     * storage fails (so artwork still shows, just without CORS safety).
     */
    private function localise(string $rawUrl): ?string
    {
        $cdnUrl = $this->trackLookup->upgradeArtworkUrl($rawUrl);

        if ($cdnUrl === '') {
            return null;
        }

        $local = $this->storage->store($cdnUrl);

        // Fall back to the CDN URL if local storage fails — artwork will show
        // but canvas color extraction may fail due to CORS.
        return $local ?? $cdnUrl;
    }
}
