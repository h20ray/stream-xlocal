<?php

namespace Modules\Radio\Services\Analytics;

use Modules\Radio\Models\RadioTrack;
use Modules\Radio\Models\RadioTrackVariant;

class ProcessedMetadataDTO
{
    public function __construct(
        public string $contentType,
        public string $cleanTitle,
        public string $cleanArtist,
        public ?string $genre = null,
        public ?string $artworkUrl = null,
        public ?RadioTrack $parentTrack = null,
        public ?RadioTrackVariant $trackVariant = null,
    ) {}
}

class MetadataPipeline
{
    public function __construct(
        protected ContentClassifier $classifier,
        protected TrackSanitizer $sanitizer,
        protected CanonicalTrackResolver $resolver,
    ) {}

    /**
     * Process raw radio stream metadata into classified, sanitized, and canonically resolved metadata.
     */
    public function process(string $rawTitle, string $rawArtist, ?string $stationName = null, ?string $streamArtworkUrl = null, bool $incrementPlayCount = true): ProcessedMetadataDTO
    {
        // 1. Classify Content Type
        $contentType = $this->classifier->classify($rawTitle, $rawArtist, $stationName);

        // 2. If music song -> resolve canonical track & variant.
        //    The classifier and resolver share one pooled iTunes lookup, so the
        //    tiebreaker lookup below is served from cache when the resolver runs.
        if ($contentType === 'song') {
            $resolved = $this->resolver->resolve($rawTitle, $rawArtist, $streamArtworkUrl, $incrementPlayCount);

            return new ProcessedMetadataDTO(
                contentType: $contentType,
                cleanTitle: $resolved->variantTitle,
                cleanArtist: $resolved->variantArtist,
                genre: $resolved->genre,
                artworkUrl: $resolved->artworkUrl,
                parentTrack: $resolved->parentTrack,
                trackVariant: $resolved->trackVariant,
            );
        }

        // 3. Fallback for non-song items
        $sanitized = $this->sanitizer->sanitize($rawTitle, $rawArtist);

        return new ProcessedMetadataDTO(
            contentType: $contentType,
            cleanTitle: $sanitized['title'],
            cleanArtist: $sanitized['artist'],
            genre: null,
            artworkUrl: $streamArtworkUrl,
            parentTrack: null,
            trackVariant: null,
        );
    }
}
