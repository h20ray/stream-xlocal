<?php

namespace Modules\Radio\Services\Analytics;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Modules\Radio\Models\RadioTrack;
use Modules\Radio\Models\RadioTrackVariant;

class CanonicalTrackResult
{
    public function __construct(
        public string $canonicalTitle,
        public string $canonicalArtist,
        public string $variantTitle,
        public string $variantArtist,
        public string $versionType,
        public ?string $genre = null,
        public ?string $itunesTrackId = null,
        public ?string $artworkUrl = null,
        public ?RadioTrack $parentTrack = null,
        public ?RadioTrackVariant $trackVariant = null,
    ) {}
}

class CanonicalTrackResolver
{
    public function __construct(
        protected TrackSanitizer $sanitizer
    ) {}

    /**
     * Resolve incoming track metadata to canonical parent track & variant models.
     */
    public function resolve(string $title, string $artist, ?string $streamArtworkUrl = null): CanonicalTrackResult
    {
        // 1. Algorithmic Sanitization
        $sanitized = $this->sanitizer->sanitize($title, $artist);
        $cleanTitle = $sanitized['title'];
        $cleanArtist = $sanitized['artist'];

        // 2. iTunes Canonical Match Lookup
        $itunesMatch = $this->queryItunes($cleanTitle, $cleanArtist);

        $finalTitle = $this->sanitizer->formatCasing($itunesMatch['title'] ?? $cleanTitle);
        $finalArtist = $this->sanitizer->formatCasing($itunesMatch['artist'] ?? $cleanArtist);
        $artworkUrl = $itunesMatch['artwork_url'] ?? $streamArtworkUrl;
        $itunesTrackId = $itunesMatch['itunes_track_id'] ?? null;
        $genre = $itunesMatch['genre'] ?? null;

        // 3. Extract Version Type & Base Title for Parent Track
        $versionType = $this->sanitizer->detectVersionType($finalTitle);
        $baseTitle = $this->sanitizer->extractBaseTitle($finalTitle);

        // 4. Find or Create Parent Canonical Track (radio_tracks)
        $parentSlug = Str::slug($finalArtist.'-'.$baseTitle);
        if (empty($parentSlug)) {
            $parentSlug = 'track-'.md5($finalArtist.':'.$baseTitle);
        }

        /** @var RadioTrack $parentTrack */
        $parentTrack = RadioTrack::firstOrCreate(
            ['slug' => $parentSlug],
            [
                'canonical_title' => $baseTitle,
                'canonical_artist' => $finalArtist,
                'genre' => $genre,
                'play_count' => 0,
            ]
        );

        if ($genre && empty($parentTrack->genre)) {
            $parentTrack->update(['genre' => $genre]);
        }

        // 5. Find or Create Track Variant (radio_track_variants)
        /** @var RadioTrackVariant $trackVariant */
        $trackVariant = RadioTrackVariant::firstOrCreate(
            [
                'track_id' => $parentTrack->id,
                'variant_title' => $finalTitle,
            ],
            [
                'variant_artist' => $finalArtist,
                'version_type' => $versionType,
                'genre' => $genre,
                'itunes_track_id' => $itunesTrackId,
                'artwork_url' => $artworkUrl,
                'play_count' => 0,
            ]
        );

        if ($genre && empty($trackVariant->genre)) {
            $trackVariant->update(['genre' => $genre]);
        }

        // Increment play counts
        $parentTrack->increment('play_count');
        $trackVariant->increment('play_count');

        if ($artworkUrl && empty($trackVariant->artwork_url)) {
            $trackVariant->update(['artwork_url' => $artworkUrl]);
        }

        return new CanonicalTrackResult(
            canonicalTitle: $baseTitle,
            canonicalArtist: $finalArtist,
            variantTitle: $finalTitle,
            variantArtist: $finalArtist,
            versionType: $versionType,
            genre: $genre,
            itunesTrackId: $itunesTrackId,
            artworkUrl: $artworkUrl,
            parentTrack: $parentTrack,
            trackVariant: $trackVariant,
        );
    }

    /**
     * Query iTunes Search API for canonical metadata.
     *
     * @return array{title?: string, artist?: string, genre?: string, artwork_url?: string, itunes_track_id?: string}|null
     */
    protected function queryItunes(string $title, string $artist): ?array
    {
        if (empty($title) || empty($artist)) {
            return null;
        }

        try {
            $term = trim($artist.' '.$title);
            $response = Http::connectTimeout(2)->timeout(3)->get('https://itunes.apple.com/search', [
                'term' => $term,
                'media' => 'music',
                'entity' => 'song',
                'limit' => 1,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                $result = $data['results'][0] ?? null;

                if ($result) {
                    $art = $result['artworkUrl100'] ?? null;
                    if (is_string($art) && $art !== '') {
                        $art = (string) str_replace('100x100bb', '600x600bb', $art);
                    } else {
                        $art = null;
                    }

                    return [
                        'title' => $result['trackName'] ?? $title,
                        'artist' => $result['artistName'] ?? $artist,
                        'genre' => $result['primaryGenreName'] ?? null,
                        'artwork_url' => $art,
                        'itunes_track_id' => isset($result['trackId']) ? (string) $result['trackId'] : null,
                    ];
                }
            }
        } catch (\Throwable $e) {
            // Fail silent on network/timeout errors
        }

        return null;
    }
}
