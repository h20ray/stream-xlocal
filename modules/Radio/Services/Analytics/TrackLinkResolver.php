<?php

namespace Modules\Radio\Services\Analytics;

/**
 * Resolves 30-second preview URLs and streaming deep links for tracks.
 *
 * Preview URLs come from the iTunes Search API (via the shared pooled
 * ItunesTrackLookup); deep links are search-based URLs that need no API keys.
 */
class TrackLinkResolver
{
    public function __construct(
        protected ItunesTrackLookup $lookup,
    ) {}

    /**
     * Resolve a 30-second preview URL and streaming deep links for a track.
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
        $results = $this->lookup->lookupMany($tracks);

        return $this->resolveManyFromResults($tracks, $results);
    }

    /**
     * Resolve previews + deep links for tracks using pre-resolved iTunes lookup results.
     *
     * @param  list<array{title: string, artist: string}>  $tracks
     * @param  array<int, array<string, mixed>|null>  $lookupResults
     * @return list<array{preview_url: string|null, itunes_track_id: string|null, deep_links: array{spotify: string, apple_music: string, youtube_music: string}}>
     */
    public function resolveManyFromResults(array $tracks, array $lookupResults): array
    {
        $resolved = [];
        foreach ($tracks as $index => $track) {
            $result = $lookupResults[$index] ?? null;

            $resolved[] = [
                'preview_url' => isset($result['previewUrl']) ? (string) $result['previewUrl'] : null,
                'itunes_track_id' => isset($result['trackId']) ? (string) $result['trackId'] : null,
                'deep_links' => $this->buildDeepLinks($track['title'], $track['artist']),
            ];
        }

        return $resolved;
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
