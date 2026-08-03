<?php

namespace Modules\Radio\Services\Analytics;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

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
 */
class ItunesTrackLookup
{
    public function __construct(
        protected TrackSanitizer $sanitizer,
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
                                'limit' => 1,
                            ]);
                    })
                    ->all();
            });

            foreach ($chunk as $index => $miss) {
                $response = $responses[(string) $index] ?? null;
                $result = $this->parse($response);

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
     * Extract the raw first result from a single pool response.
     *
     * @param  mixed  $response
     * @return array<string, mixed>|null
     */
    protected function parse($response): ?array
    {
        try {
            if (! $response instanceof Response || ! $response->successful()) {
                return null;
            }

            $result = $response->json('results.0');

            return is_array($result) ? $result : null;
        } catch (\Throwable) {
            return null;
        }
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
