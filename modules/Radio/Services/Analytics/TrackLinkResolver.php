<?php

namespace Modules\Radio\Services\Analytics;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class TrackLinkResolver
{
    public function __construct(
        protected TrackSanitizer $sanitizer,
    ) {}

    /**
     * Resolve a 30-second preview URL and streaming deep links for a track.
     *
     * Preview comes from the iTunes Search API (already used across the module);
     * deep links are search-based URLs that need no API keys.
     *
     * @return array{preview_url: string|null, itunes_track_id: string|null, deep_links: array{spotify: string, apple_music: string, youtube_music: string}}
     */
    public function resolve(string $title, string $artist): array
    {
        return $this->resolveMany([['title' => $title, 'artist' => $artist]])[0];
    }

    /**
     * Resolve previews + deep links for many tracks at once.
     *
     * Deep links are built locally (no network). Preview URLs come from the
     * iTunes Search API: cached hits are reused, and every cache miss is fetched
     * in a single concurrent HTTP pool so total wall time is bounded to roughly
     * one request timeout regardless of track count — this keeps the cold-cache
     * chart build from serializing dozens of network round-trips.
     *
     * @param  list<array{title: string, artist: string}>  $tracks
     * @return list<array{preview_url: string|null, itunes_track_id: string|null, deep_links: array{spotify: string, apple_music: string, youtube_music: string}}>
     */
    public function resolveMany(array $tracks): array
    {
        $previews = $this->resolvePreviews($tracks);

        $resolved = [];
        foreach ($tracks as $index => $track) {
            $preview = $previews[$index] ?? null;

            $resolved[] = [
                'preview_url' => $preview['preview_url'] ?? null,
                'itunes_track_id' => $preview['itunes_track_id'] ?? null,
                'deep_links' => $this->buildDeepLinks($track['title'], $track['artist']),
            ];
        }

        return $resolved;
    }

    /**
     * Resolve iTunes preview data for each track, keyed by original index.
     *
     * Cached entries are served immediately; misses are batched into one
     * concurrent HTTP pool and then written back to the cache.
     *
     * @param  list<array{title: string, artist: string}>  $tracks
     * @return array<int, array{preview_url: string|null, itunes_track_id: string|null}|null>
     */
    protected function resolvePreviews(array $tracks): array
    {
        $previews = [];
        $misses = [];

        foreach ($tracks as $index => $track) {
            $title = $track['title'];
            $artist = $track['artist'];

            if ($title === '' || $artist === '') {
                $previews[$index] = null;

                continue;
            }

            $cacheKey = $this->cacheKey($title, $artist);
            $cached = Cache::get($cacheKey);

            if ($cached !== null) {
                $previews[$index] = $cached;

                continue;
            }

            $misses[$index] = ['title' => $title, 'artist' => $artist, 'cache_key' => $cacheKey];
        }

        if ($misses === []) {
            return $previews;
        }

        $responses = Http::pool(function ($pool) use ($misses) {
            return collect($misses)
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

        foreach ($misses as $index => $miss) {
            $preview = $this->parseItunesResponse($responses[(string) $index] ?? null);
            $previews[$index] = $preview;

            if ($preview !== null) {
                Cache::put($miss['cache_key'], $preview, now()->addHours(24));
            }
        }

        return $previews;
    }

    /**
     * Extract preview data from a single iTunes pool response.
     *
     * @param  mixed  $response
     * @return array{preview_url: string|null, itunes_track_id: string|null}|null
     */
    protected function parseItunesResponse($response): ?array
    {
        try {
            if (! $response instanceof Response || ! $response->successful()) {
                return null;
            }

            $result = $response->json('results.0');

            if (is_array($result)) {
                return [
                    'preview_url' => isset($result['previewUrl']) ? (string) $result['previewUrl'] : null,
                    'itunes_track_id' => isset($result['trackId']) ? (string) $result['trackId'] : null,
                ];
            }
        } catch (\Throwable) {
            // Fail silent on network/timeout/parse errors — deep links still work without a preview.
        }

        return null;
    }

    /**
     * Build the 24-hour cache key for a track's preview lookup.
     */
    protected function cacheKey(string $title, string $artist): string
    {
        return 'itunes_preview:'.md5(mb_strtolower($artist.':'.$title));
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

    /**
     * Build search-based deep links for the three major streaming services.
     *
     * @return array{spotify: string, apple_music: string, youtube_music: string}
     */
    protected function buildDeepLinks(string $title, string $artist): array
    {
        $query = trim($artist.' '.$title);

        return [
            'spotify' => 'https://open.spotify.com/search/'.rawurlencode($query),
            'apple_music' => 'https://music.apple.com/search?'.http_build_query(['term' => $query]),
            'youtube_music' => 'https://music.youtube.com/search?'.http_build_query(['q' => $query]),
        ];
    }
}
