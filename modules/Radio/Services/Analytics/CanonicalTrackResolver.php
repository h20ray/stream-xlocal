<?php

namespace Modules\Radio\Services\Analytics;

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
        protected TrackSanitizer $sanitizer,
        protected ItunesTrackLookup $trackLookup,
    ) {}

    /**
     * Resolve incoming track metadata to canonical parent track & variant models.
     *
     * Play counts are only incremented when $incrementPlayCount is true. The
     * caller (MetadataService) passes whether the station actually switched
     * tracks — the resolver runs on every metadata sync tick, and counting each
     * tick (not each distinct track) would inflate play counts dozens-fold for
     * a single song that plays for several minutes.
     */
    public function resolve(string $title, string $artist, ?string $streamArtworkUrl = null, bool $incrementPlayCount = true): CanonicalTrackResult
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

        // 4. iTunes Search Lookup only if missing complete local metadata.
        //    Shared pooled lookup — same 24h cache as the chart and previews.
        if (! $existingVariant || empty($artworkUrl) || empty($genre)) {
            $raw = $this->trackLookup->lookup($cleanTitle, $cleanArtist);

            if (is_array($raw)) {
                $itunesMatch = [
                    'title' => (string) ($raw['trackName'] ?? $cleanTitle),
                    'artist' => (string) ($raw['artistName'] ?? $cleanArtist),
                    'genre' => isset($raw['primaryGenreName']) ? (string) $raw['primaryGenreName'] : null,
                    'artwork_url' => ! empty($raw['artworkUrl100'])
                        ? $this->trackLookup->upgradeArtworkUrl((string) $raw['artworkUrl100'])
                        : null,
                    'itunes_track_id' => isset($raw['trackId']) ? (string) $raw['trackId'] : null,
                ];

                // String Similarity Guard: Protect against iTunes returning low-confidence/mismatched artist names (e.g. Tulu vs Tulus)
                if ($this->isSimilarString($cleanArtist, $itunesMatch['artist'])) {
                    $finalArtist = $this->sanitizer->formatCasing($itunesMatch['artist']);
                }

                $itunesVersionType = $this->sanitizer->detectVersionType($itunesMatch['title']);

                // Only adopt iTunes title if version types match (e.g. don't replace an original track with a remix variant)
                if ($versionType === $itunesVersionType && $this->isSimilarString($cleanTitle, $itunesMatch['title'])) {
                    $finalTitle = $this->sanitizer->formatCasing($itunesMatch['title']);
                }

                $artworkUrl = $artworkUrl ?: $itunesMatch['artwork_url'];
                $itunesTrackId = $itunesTrackId ?: $itunesMatch['itunes_track_id'];
                $genre = $genre ?: $itunesMatch['genre'];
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
        if ($incrementPlayCount) {
            $parentTrack->increment('play_count');
            $trackVariant->increment('play_count');
        }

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
