<?php

namespace Modules\Radio\Services\Analytics;

use Illuminate\Support\Facades\Cache;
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

        // 2. Extract Version Type & Base Title for Parent Track
        $versionType = $this->sanitizer->detectVersionType($cleanTitle);
        $baseTitle = $this->sanitizer->extractBaseTitle($cleanTitle);

        $parentSlug = Str::slug($cleanArtist.'-'.$baseTitle);
        if (empty($parentSlug)) {
            $parentSlug = 'track-'.md5($cleanArtist.':'.$baseTitle);
        }

        // 3. Local-First Database Lookup to avoid unnecessary external HTTP calls
        $existingTrack = RadioTrack::where('slug', $parentSlug)->first();
        $existingVariant = null;
        if ($existingTrack) {
            $existingVariant = RadioTrackVariant::where('track_id', $existingTrack->id)
                ->where('variant_title', $cleanTitle)
                ->first();
        }

        $finalTitle = $cleanTitle;
        $finalArtist = $cleanArtist;
        $artworkUrl = $existingVariant->artwork_url ?? $streamArtworkUrl;
        $itunesTrackId = $existingVariant?->itunes_track_id;
        $genre = $existingVariant->genre ?? $existingTrack?->genre;

        // 4. iTunes Search Lookup only if missing complete local metadata
        if (! $existingVariant || empty($artworkUrl) || empty($genre)) {
            $itunesMatch = $this->queryItunesCached($cleanTitle, $cleanArtist);

            if ($itunesMatch) {
                // String Similarity Guard: Protect against iTunes returning low-confidence/mismatched artist names (e.g. Tulu vs Tulus)
                if ($this->isSimilarString($cleanArtist, $itunesMatch['artist'])) {
                    $finalArtist = $this->sanitizer->formatCasing($itunesMatch['artist']);
                }
                if ($this->isSimilarString($cleanTitle, $itunesMatch['title'])) {
                    $finalTitle = $this->sanitizer->formatCasing($itunesMatch['title']);
                }

                $artworkUrl = $artworkUrl ?: ($itunesMatch['artwork_url'] ?? null);
                $itunesTrackId = $itunesTrackId ?: ($itunesMatch['itunes_track_id'] ?? null);
                $genre = $genre ?: ($itunesMatch['genre'] ?? null);
            }
        }

        // 5. Find or Create Parent Canonical Track (radio_tracks)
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

        // 6. Find or Create Track Variant (radio_track_variants)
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
     * Query iTunes with 24-hour cache layer.
     *
     * @return array{title: string, artist: string, genre: string|null, artwork_url: string|null, itunes_track_id: string|null}|null
     */
    protected function queryItunesCached(string $title, string $artist): ?array
    {
        $cacheKey = 'itunes_search:'.md5(mb_strtolower($artist.':'.$title));

        return Cache::remember($cacheKey, now()->addHours(24), function () use ($title, $artist) {
            return $this->queryItunes($title, $artist);
        });
    }

    /**
     * Query iTunes Search API for canonical metadata.
     *
     * @return array{title: string, artist: string, genre: string|null, artwork_url: string|null, itunes_track_id: string|null}|null
     */
    protected function queryItunes(string $title, string $artist): ?array
    {
        if (empty($title) || empty($artist)) {
            return null;
        }

        try {
            // Use the primary artist only — full multi-artist strings (e.g.
            // "The Lantis, Kunto Aji") return zero iTunes results.
            $term = trim($this->sanitizer->extractPrimaryArtist($artist).' '.$title);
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
                        'title' => (string) ($result['trackName'] ?? $title),
                        'artist' => (string) ($result['artistName'] ?? $artist),
                        'genre' => isset($result['primaryGenreName']) ? (string) $result['primaryGenreName'] : null,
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

    /**
     * Calculate string similarity threshold (minimum match or prefix match for featured artists) to guard against bad external replacements.
     */
    protected function isSimilarString(string $source, string $target): bool
    {
        $normSource = mb_strtolower(trim($source));
        $normTarget = mb_strtolower(trim($target));

        if ($normSource === $normTarget) {
            return true;
        }

        if (empty($normSource) || empty($normTarget)) {
            return false;
        }

        // Allow featured artist extensions e.g. "The Weeknd" -> "The Weeknd & Ariana Grande"
        if (str_starts_with($normTarget, $normSource) || str_starts_with($normSource, $normTarget)) {
            return true;
        }

        similar_text($normSource, $normTarget, $percent);

        return $percent >= 60.0;
    }
}
