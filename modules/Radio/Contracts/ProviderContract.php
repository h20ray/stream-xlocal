<?php

namespace Modules\Radio\Contracts;

use Modules\Radio\DTO\DiscoveryResult;
use Modules\Radio\DTO\HealthInfo;
use Modules\Radio\DTO\ListenersInfo;
use Modules\Radio\DTO\MetadataInfo;

interface ProviderContract
{
    /**
     * Attempt automatic station discovery from a URL.
     *
     * @throws \Exception
     */
    public function discover(string $url): DiscoveryResult;

    /**
     * Validate connectivity and settings.
     */
    public function validate(string $url): bool;

    /**
     * Fetch current metadata (artist, title, artwork, history).
     */
    public function fetchMetadata(string $apiBaseUrl, string $stationIdentifier): MetadataInfo;

    /**
     * Fetch health status of the API and stream.
     */
    public function fetchHealth(string $apiBaseUrl, string $stationIdentifier, string $streamUrl): HealthInfo;

    /**
     * Fetch current listeners count.
     */
    public function fetchListeners(string $apiBaseUrl, string $stationIdentifier): ListenersInfo;

    /**
     * Normalize host URLs.
     */
    public function normalizeUrl(string $url): string;

    /**
     * Find standard stream mount name from a URL.
     */
    public function findMount(string $url): ?string;

    /**
     * Fetch requestable songs from AzuraCast.
     */
    public function fetchRequestableSongs(string $apiBaseUrl, string $stationIdentifier): array;

    /**
     * Submit a song request to AzuraCast.
     */
    public function submitSongRequest(string $apiBaseUrl, string $stationIdentifier, string $requestId): bool;
}
