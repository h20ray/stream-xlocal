<?php

namespace Modules\Radio\Providers\Icecast;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Modules\Radio\Contracts\ProviderContract;
use Modules\Radio\DTO\DiscoveryResult;
use Modules\Radio\DTO\HealthInfo;
use Modules\Radio\DTO\ListenersInfo;
use Modules\Radio\DTO\MetadataInfo;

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
        try {
            $response = Http::connectTimeout(1)
                ->timeout(1.5)
                ->withHeaders(['Icy-MetaData' => '1'])
                ->withOptions(['stream' => true])
                ->get($url);

            $headers = array_change_key_case($response->headers(), CASE_LOWER);
            $result = [];

            if (! empty($headers['icy-name'][0])) {
                $result['name'] = $headers['icy-name'][0];
            }

            if (! empty($headers['icy-genre'][0])) {
                $result['genre'] = $headers['icy-genre'][0];
            }

            if (! empty($headers['icy-description'][0])) {
                $result['description'] = $headers['icy-description'][0];
            }

            if (! empty($headers['icy-url'][0])) {
                $result['url'] = $headers['icy-url'][0];
            }

            // Detect codec from content-type
            $contentType = $headers['content-type'][0] ?? '';
            if (Str::contains($contentType, 'aac')) {
                $result['codec'] = 'aac';
            } elseif (Str::contains($contentType, 'ogg')) {
                $result['codec'] = 'ogg';
            } elseif (Str::contains($contentType, 'mpeg') || Str::contains($contentType, 'mp3')) {
                $result['codec'] = 'mp3';
            }

            // Parse bitrate from icy-audio-info (e.g. "bitrate=64;samplerate=44100;channels=2")
            $audioInfo = $headers['icy-audio-info'][0] ?? '';
            if (preg_match('/bitrate=(\d+)/', $audioInfo, $matches)) {
                $result['bitrate'] = (int) $matches[1];
            }

            // Also check icy-br header as fallback
            if (! isset($result['bitrate']) && ! empty($headers['icy-br'][0])) {
                $result['bitrate'] = (int) $headers['icy-br'][0];
            }

            // Close the streamed body so the socket isn't leaked until GC.
            $response->toPsrResponse()->getBody()->close();

            return $result;
        } catch (\Throwable) {
            return [];
        }
    }
}
