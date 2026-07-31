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
        protected CanonicalTrackResolver $resolver
    ) {}

    /**
     * Process raw radio stream metadata into classified, sanitized, and canonically resolved metadata.
     */
    public function process(string $rawTitle, string $rawArtist, ?string $stationName = null, ?string $streamArtworkUrl = null): ProcessedMetadataDTO
    {
        // 1. Classify Content Type
        $contentType = $this->classifier->classify($rawTitle, $rawArtist, $stationName);

        // 2. If music song -> resolve canonical track & variant
        if ($contentType === 'song') {
            $resolved = $this->resolver->resolve($rawTitle, $rawArtist, $streamArtworkUrl);

            return new ProcessedMetadataDTO(
                contentType: 'song',
                cleanTitle: $resolved->variantTitle,
                cleanArtist: $resolved->variantArtist,
                artworkUrl: $resolved->artworkUrl,
                parentTrack: $resolved->parentTrack,
                trackVariant: $resolved->trackVariant
            );
        }

        // 3. Non-song (Station ID, Ad Spot, Promo, Sweeper, Cue Code) -> Sanitize presentation string
        $sanitized = $this->sanitizer->sanitize($rawTitle, $rawArtist);

        return new ProcessedMetadataDTO(
            contentType: $contentType,
            cleanTitle: $sanitized['title'],
            cleanArtist: $sanitized['artist'],
            artworkUrl: $streamArtworkUrl,
            parentTrack: null,
            trackVariant: null
        );
    }
}
