<?php

namespace Modules\Radio\Providers\Manual;

use Illuminate\Support\Facades\Http;
use Modules\Radio\Contracts\ProviderContract;
use Modules\Radio\DTO\DiscoveryResult;
use Modules\Radio\DTO\HealthInfo;
use Modules\Radio\DTO\ListenersInfo;
use Modules\Radio\DTO\MetadataInfo;

class ManualProvider implements ProviderContract
{
    /**
     * Attempt automatic station discovery from a URL.
     */
    public function discover(string $url): DiscoveryResult
    {
        return new DiscoveryResult(
            name: 'Manual Stream',
            streamUrl: $url,
            codec: 'mp3',
            bitrate: 128,
            mountName: null,
            apiBaseUrl: null,
            stationIdentifier: null,
            supportsMetadata: false,
            supportsHistory: false,
            supportsListeners: false,
            supportsArtwork: false,
            supportsRequests: false,
            availableStations: []
        );
    }

    /**
     * Validate connectivity and settings.
     */
    public function validate(string $url): bool
    {
        try {
            $response = Http::timeout(3)->connectTimeout(2)->get($url);

            return $response->successful();
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Fetch current metadata (manual streams return static title).
     */
    public function fetchMetadata(string $apiBaseUrl, string $stationIdentifier): MetadataInfo
    {
        return new MetadataInfo(title: 'Station Stream', artist: 'Live Feed', listeners: 0);
    }

    /**
     * Fetch health status.
     */
    public function fetchHealth(string $apiBaseUrl, string $stationIdentifier, string $streamUrl): HealthInfo
    {
        $isStreamUp = false;
        try {
            $response = Http::timeout(3)->connectTimeout(2)->head($streamUrl);
            $isStreamUp = $response->successful();
        } catch (\Throwable) {
            try {
                $response = Http::timeout(3)->connectTimeout(2)->get($streamUrl);
                $isStreamUp = $response->successful();
            } catch (\Throwable) {
                // offline
            }
        }

        return new HealthInfo(
            status: $isStreamUp ? 'healthy' : 'offline',
            message: $isStreamUp ? 'Manual stream is healthy.' : 'Manual stream unreachable.',
            score: $isStreamUp ? 100 : 0,
            isStreamUp: $isStreamUp,
            isApiUp: true
        );
    }

    /**
     * Fetch current listeners count.
     */
    public function fetchListeners(string $apiBaseUrl, string $stationIdentifier): ListenersInfo
    {
        return new ListenersInfo(0);
    }

    /**
     * Normalize host URLs.
     */
    public function normalizeUrl(string $url): string
    {
        return $url;
    }

    /**
     * Find standard stream mount name from a URL.
     */
    public function findMount(string $url): ?string
    {
        return null;
    }

    /**
     * Fetch requestable songs.
     */
    public function fetchRequestableSongs(string $apiBaseUrl, string $stationIdentifier): array
    {
        return [];
    }

    /**
     * Submit song request.
     */
    public function submitSongRequest(string $apiBaseUrl, string $stationIdentifier, string $requestId): bool
    {
        return false;
    }
}
