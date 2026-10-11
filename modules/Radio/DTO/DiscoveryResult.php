<?php

namespace Modules\Radio\DTO;

class DiscoveryResult
{
    public function __construct(
        public string $name,
        public string $streamUrl,
        public ?string $codec = null,
        public ?int $bitrate = null,
        public ?string $mountName = null,
        public ?string $apiBaseUrl = null,
        public ?string $stationIdentifier = null,
        public bool $supportsMetadata = true,
        public bool $supportsHistory = true,
        public bool $supportsListeners = true,
        public bool $supportsArtwork = true,
        public bool $supportsRequests = false,
        public array $availableStations = [],
        public ?string $genre = null,
        public ?string $description = null,
        public ?string $website = null,
        public ?string $streamType = null,
    ) {}

    /**
     * Convert the DTO to array.
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'stream_url' => $this->streamUrl,
            'codec' => $this->codec,
            'bitrate' => $this->bitrate,
            'mount_name' => $this->mountName,
            'api_base_url' => $this->apiBaseUrl,
            'station_identifier' => $this->stationIdentifier,
            'supports_metadata' => $this->supportsMetadata,
            'supports_history' => $this->supportsHistory,
            'supports_listeners' => $this->supportsListeners,
            'supports_artwork' => $this->supportsArtwork,
            'supports_requests' => $this->supportsRequests,
            'available_stations' => $this->availableStations,
            'genre' => $this->genre,
            'description' => $this->description,
            'website' => $this->website,
            'stream_type' => $this->streamType,
        ];
    }
}
