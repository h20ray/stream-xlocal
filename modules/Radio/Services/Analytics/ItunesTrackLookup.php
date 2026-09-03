<?php

namespace Modules\Radio\Services\Analytics;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Modules\Radio\Services\Artwork\ArtistMatcher;

/**
 * Shared pooled iTunes Search API lookup for track metadata.
 *
 * Both the chart's artwork resolution and preview resolution query the same
 * endpoint with the same term strategy (primary artist only — full multi-artist
 * strings return zero results because the feature token poisons AND-matching).
 * Pooling every cold-cache miss into a single concurrent request batch bounds
 * chart build time to roughly one request timeout regardless of track count.
 *
 * Cache semantics:
 *   - 24h TTL on successful lookups (misses and hits alike).
 *   - '' marks a definitive miss (iTunes answered 200 with no results).
 *   - Network failures / timeouts / 5xx are NOT cached, so a transient outage
 *     is retried on the next build instead of sticking for the TTL.
 *
 * Result verification:
 *   The Search API returns whatever tops its relevance ranking for the term,
 *   which is not necessarily the requested track. A search for "Slchld Love
 *   Is A Mystery" can surface Robbie Dupree's "Love is a Mystery (Remastered)"
 *   as results.0. Accepting it blindly would cache a wrong-artist hit that
 *   poisons the classification suggestions, genre enrichment, and artwork
 *   fast path. So results whose artistName does not match the searched artist
 *   are treated as definitive misses instead of hits.
 */
class ItunesTrackLookup
{
    public function __construct(
        protected TrackSanitizer $sanitizer,
        protected ArtistMatcher $artistMatcher,
    ) {}

    /**
     * Look up raw iTunes track metadata for a single track.
     *
     * @return array<string, mixed>|null
     */
    public function lookup(string $title, string $artist): ?array
    {
        $results = $this->lookupMany([['title' => $title, 'artist' => $artist]]);

        return $results[0] ?? null;
    }

    /**
     * Store a raw iTunes result in the shared cache.
     *
     * Used by consumers that resolve data through their own deeper pipelines
     * (e.g. the scored artwork resolver) so the fast path never has to repeat
     * their work.
     *
     * @param  array<string, mixed>  $rawResult
     */
    public function remember(string $title, string $artist, array $rawResult): void
    {
        Cache::put($this->cacheKey($title, $artist), $rawResult, now()->addHours(24));
    }

    /**
     * Upgrade an iTunes artwork URL to the 600×600 format.
     *
     * Handles any size token (artworkUrl30/60/100/300 are all the same CDN URL
     * with a size suffix), so every caller shares one transform.
     */
    public function upgradeArtworkUrl(string $url): string
    {
        if ($url === '') {
            return '';
        }

        return preg_replace('/\d+x\d+bb\.jpg/', '600x600bb.jpg', $url) ?: $url;
    }

    /**
     * Look up raw iTunes track metadata for many tracks at once.
     *
     * @param  list<array{title: string, artist: string}>  $tracks
     * @return array<int, array<string, mixed>|null> Raw iTunes results.0 per track, keyed by original index.
     */
    public function lookupMany(array $tracks): array
    {
        $results = [];
        $misses = [];

        foreach ($tracks as $index => $track) {
            $title = $track['title'];
            $artist = $track['artist'];

            if ($title === '' || $artist === '') {
                $results[$index] = null;

                continue;
            }

            $cacheKey = $this->cacheKey($title, $artist);
            $cached = Cache::get($cacheKey);

            if ($cached !== null) {
                $results[$index] = $cached !== '' ? $cached : null;

                continue;
            }

            $misses[$index] = ['title' => $title, 'artist' => $artist, 'cache_key' => $cacheKey];
        }

        if ($misses === []) {
            return $results;
        }

        // Bound concurrent iTunes requests: a single cold 15-item page must not
        // open 15 simultaneous connections. Chunking caps each batch at 4, so
        // worst-case first-page latency drops from one-timeout × every-item to
        // ceil(count / 4) × one-timeout.
        $chunks = array_chunk($misses, 4, true);

        foreach ($chunks as $chunk) {
            $responses = Http::pool(function ($pool) use ($chunk) {
                return collect($chunk)
                    ->map(function (array $miss, int $index) use ($pool) {
                        return $pool->as((string) $index)
                            ->connectTimeout(2)
                            ->timeout(3)
                            ->get('https://itunes.apple.com/search', [
                                'term' => $this->searchTerm($miss['title'], $miss['artist']),
                                'media' => 'music',
                                'entity' => 'song',
                                // Fetch a candidate pool rather than a single hit:
                                // with limit=1 iTunes surfaces whatever ranks top
                                // for the term (e.g. Robbie Dupree for a slchld
                                // search) even when the real artist is present.
                                'limit' => 10,
                            ]);
                    })
                    ->all();
            });

            foreach ($chunk as $index => $miss) {
                $response = $responses[(string) $index] ?? null;
                $result = $this->parse($response, $miss['artist'], $miss['title']);

                if ($result === null) {
                    // Only a successful-but-empty response is a definitive miss
                    // worth caching; failed requests are retried on the next build.
                    if ($response instanceof Response && $response->successful()) {
                        Cache::put($miss['cache_key'], '', now()->addHours(24));
                    }

                    $results[$index] = null;

                    continue;
                }

                Cache::put($miss['cache_key'], $result, now()->addHours(24));
                $results[$index] = $result;
            }
        }

        return $results;
    }

    /**
     * Verify a parsed iTunes result actually belongs to the searched artist.
     *
     * Results without an artistName (minimal preview payloads, some test
     * fixtures) are not verifiable and pass through. When an artistName is
     * present it must score as a match against the searched artist.
     *
     * Identical-field tracks (title === artist, e.g. "Dive / Dive") carry no
     * independent artist signal — the "artist" is just the title duplicated —
     * so verification is skipped and the relevance-ranked result is trusted.
     *
     * @param  array<string, mixed>  $result
     */
    protected function matchesArtist(string $artist, string $title, array $result): bool
    {
        $resultArtist = trim((string) ($result['artistName'] ?? ''));

        if ($resultArtist === '') {
            return true;
        }

        if (mb_strtolower(trim($artist)) === mb_strtolower(trim($title))) {
            return true;
        }

        return $this->artistMatcher->match($artist, $resultArtist, $artist)['match'];
    }

    /**
     * Pick the first result in a pool response whose artist matches the search.
     *
     * Relevance ranking is not a safe proxy for correctness: iTunes may place
     * a different artist's same-named track above the real one. Scanning the
     * candidate pool (limit=10) and returning the first artist-verified result
     * resolves tracks like slchld's "love is a mystery" that rank below an
     * unrelated cover.
     *
     * @param  mixed  $response
     * @return array<string, mixed>|null
     */
    protected function parse($response, string $artist, string $title): ?array
    {
        try {
            if (! $response instanceof Response || ! $response->successful()) {
                return null;
            }

            $results = $response->json('results') ?? [];

            $matchingCandidates = [];
            foreach ($results as $result) {
                if (! is_array($result)) {
                    continue;
                }

                if ($this->matchesArtist($artist, $title, $result)) {
                    $matchingCandidates[] = $result;
                }
            }

            if ($matchingCandidates === []) {
                return null;
            }

            return $this->pickBestCandidate($matchingCandidates, $title);
        } catch (\Throwable) {
            return null;
        }
    }

    public const MIN_HIGH_CONFIDENCE_SCORE = 1000;

    /**
     * Determine whether an iTunes candidate represents a verified High Confidence match.
     *
     * Requires the score to meet or exceed MIN_HIGH_CONFIDENCE_SCORE (which mandates
     * version type alignment) and a valid matched result.
     *
     * @param  array<string, mixed>|null  $candidate
     */
    public function isHighConfidence(?array $candidate): bool
    {
        if ($candidate === null) {
            return false;
        }

        if (isset($candidate['_score'])) {
            return ((int) $candidate['_score']) >= self::MIN_HIGH_CONFIDENCE_SCORE;
        }

        // Backward-compatibility for test stubs / cached items lacking explicit _score
        return ! empty($candidate['trackId']) || ! empty($candidate['trackName']);
    }

    /**
     * Pick the best matching candidate from artist-matched iTunes results based on
     * version type alignment (e.g. original vs remix), title match, and string similarity.
     *
     * @param  list<array<string, mixed>>  $candidates
     * @return array<string, mixed>
     */
    protected function pickBestCandidate(array $candidates, string $title): array
    {
        $searchedVersionType = $this->sanitizer->detectVersionType($title);
        $searchedBaseTitle = mb_strtolower($this->sanitizer->extractBaseTitle($title));
        $normSearchedTitle = mb_strtolower(trim($title));

        $bestScore = -1;
        $bestCandidate = $candidates[0];

        foreach ($candidates as $candidate) {
            $candTitle = (string) ($candidate['trackName'] ?? '');
            $candVersionType = $this->sanitizer->detectVersionType($candTitle);
            $candBaseTitle = mb_strtolower($this->sanitizer->extractBaseTitle($candTitle));
            $normCandTitle = mb_strtolower(trim($candTitle));

            $score = 0;

            // 1. Version Type Alignment (e.g. original vs remix/live/acoustic)
            if ($candVersionType === $searchedVersionType) {
                $score += 1000;
            }

            // 2. Exact Title Match
            if ($normCandTitle !== '' && $normCandTitle === $normSearchedTitle) {
                $score += 500;
            }

            // 3. Base Canonical Title Match
            if ($candBaseTitle !== '' && $candBaseTitle === $searchedBaseTitle) {
                $score += 200;
            }

            // 4. String Similarity
            if ($normCandTitle !== '') {
                similar_text($normSearchedTitle, $normCandTitle, $percent);
                $score += (int) round($percent);
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestCandidate = $candidate;
            }
        }

        $bestCandidate['_score'] = $bestScore;

        return $bestCandidate;
    }

    /**
     * Build the 24-hour cache key for a track lookup.
     */
    protected function cacheKey(string $title, string $artist): string
    {
        return 'itunes_track_lookup:'.md5(mb_strtolower($artist.':'.$title));
    }

    /**
     * Build the iTunes search term for a track.
     *
     * Uses the primary artist only: full multi-artist strings (e.g. "The Lantis,
     * Kunto Aji") return zero results from the iTunes Search API because the
     * feature token poisons the AND-matching term.
     */
    protected function searchTerm(string $title, string $artist): string
    {
        $primaryArtist = $this->sanitizer->extractPrimaryArtist($artist);

        return trim($primaryArtist.' '.$title);
    }
}
