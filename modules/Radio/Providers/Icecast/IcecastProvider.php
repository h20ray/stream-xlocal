<?php

namespace Modules\Radio\Providers\Icecast;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Modules\Radio\Contracts\ProviderContract;
use Modules\Radio\DTO\DiscoveryResult;
use Modules\Radio\DTO\HealthInfo;
use Modules\Radio\DTO\ListenersInfo;
use Modules\Radio\DTO\MetadataInfo;
use Modules\Radio\Services\StreamIcyProbe;

class IcecastProvider implements ProviderContract
{
    /**
     * Attempt automatic station discovery from a URL.
     *
     * Probes ICY headers from the stream to extract station name,
     * genre, website, codec, and bitrate.
     */
    public function discover(string $url): DiscoveryResult
    {
        $normalizedBase = $this->normalizeUrl($url);
        $mount = $this->findMount($url);

        // Probe ICY metadata headers from the actual stream
        $icy = $this->probeIcyHeaders($url);

        $codec = $icy['codec'] ?? 'mp3';
        $bitrate = $icy['bitrate'] ?? 128;

        return new DiscoveryResult(
            name: $icy['name'] ?? 'Icecast Stream',
            streamUrl: $url,
            codec: $codec,
            bitrate: $bitrate,
            mountName: $mount,
            apiBaseUrl: $normalizedBase,
            stationIdentifier: $mount ?? '',
            supportsMetadata: true,
            supportsHistory: false,
            supportsListeners: true,
            supportsArtwork: false,
            supportsRequests: false,
            availableStations: [],
            genre: $icy['genre'] ?? null,
            description: $icy['description'] ?? null,
            website: $icy['url'] ?? null,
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
     * Fetch current metadata.
     */
    public function fetchMetadata(string $apiBaseUrl, string $stationIdentifier): MetadataInfo
    {
        try {
            $url = rtrim($apiBaseUrl, '/').'/status-json.xsl';
            $response = Http::connectTimeout(1)->timeout(1.5)->get($url);

            if ($response->successful()) {
                $data = $response->json();
                $sources = $data['icestats']['source'] ?? [];

                if (isset($sources['mount'])) {
                    $sources = [$sources];
                }

                foreach ($sources as $source) {
                    $mount = '/'.ltrim($source['mount'] ?? '', '/');
                    if ($mount === '/'.ltrim($stationIdentifier, '/')) {
                        $title = $source['title'] ?? null;
                        $artist = null;

                        if ($title && Str::contains($title, ' - ')) {
                            [$artist, $title] = explode(' - ', $title, 2);
                        }

                        return new MetadataInfo(
                            title: $title ?? 'Unknown',
                            artist: $artist ?? 'Unknown',
                            listeners: (int) ($source['listeners'] ?? 0)
                        );
                    }
                }
            }
        } catch (\Throwable $e) {
            throw new \RuntimeException('Failed to fetch Icecast metadata: '.$e->getMessage(), 0, $e);
        }

        throw new \RuntimeException('Failed to fetch Icecast metadata: Mount point not found or server returned invalid status.');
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
            message: $isStreamUp ? 'Icecast stream is healthy.' : 'Icecast stream unreachable.',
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
        $meta = $this->fetchMetadata($apiBaseUrl, $stationIdentifier);

        return new ListenersInfo($meta->listeners);
    }

    /**
     * Normalize host URLs.
     */
    public function normalizeUrl(string $url): string
    {
        $parsed = parse_url($url);
        $scheme = $parsed['scheme'] ?? 'http';
        $host = $parsed['host'] ?? '';
        $port = isset($parsed['port']) ? ':'.$parsed['port'] : '';

        return $scheme.'://'.$host.$port;
    }

    /**
     * Find standard stream mount name from a URL.
     */
    public function findMount(string $url): ?string
    {
        $path = parse_url($url, PHP_URL_PATH);

        return $path ? '/'.ltrim($path, '/') : null;
    }

    /**
     * Fetch requestable songs (Not supported by Icecast out-of-the-box).
     */
    public function fetchRequestableSongs(string $apiBaseUrl, string $stationIdentifier): array
    {
        return [];
    }

    /**
     * Submit song request (Not supported by Icecast out-of-the-box).
     */
    public function submitSongRequest(string $apiBaseUrl, string $stationIdentifier, string $requestId): bool
    {
        return false;
    }

    /**
     * Probe ICY headers from a stream URL to extract station metadata.
     *
     * @return array{name?: string, genre?: string, description?: string, url?: string, codec?: string, bitrate?: int}
     */
    protected function probeIcyHeaders(string $url): array
    {
        return app(StreamIcyProbe::class)->probe($url);
    }
}
