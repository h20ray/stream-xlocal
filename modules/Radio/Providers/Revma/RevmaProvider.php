<?php

namespace Modules\Radio\Providers\Revma;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Modules\Radio\Contracts\ProviderContract;
use Modules\Radio\DTO\DiscoveryResult;
use Modules\Radio\DTO\HealthInfo;
use Modules\Radio\DTO\ListenersInfo;
use Modules\Radio\DTO\MetadataInfo;

class RevmaProvider implements ProviderContract
{
    /**
     * Attempt automatic station discovery from a Revma stream URL.
     */
    public function discover(string $url): DiscoveryResult
    {
        $normalizedBase = $this->normalizeUrl($url);
        $mount = $this->findMount($url);

        // Probe ICY metadata headers from the actual stream
        $icy = $this->probeIcyHeaders($url);

        $codec = $icy['codec'] ?? 'aac';
        $bitrate = $icy['bitrate'] ?? 64;

        $name = $icy['name'] ?? ($mount ? 'Revma '.ltrim($mount, '/') : 'Revma Stream');

        return new DiscoveryResult(
            name: $name,
            streamUrl: $url,
            codec: $codec,
            bitrate: $bitrate,
            mountName: $mount,
            apiBaseUrl: $normalizedBase,
            stationIdentifier: $mount ?? '',
            supportsMetadata: true,
            supportsHistory: false,
            supportsListeners: true,
            supportsArtwork: true,
            supportsRequests: false,
            availableStations: [],
            genre: $icy['genre'] ?? null,
            description: $icy['description'] ?? null,
            website: $icy['url'] ?? null
        );
    }

    /**
     * Validate connectivity and settings.
     */
    public function validate(string $url): bool
    {
        try {
            $response = Http::connectTimeout(2)->timeout(3)->get($url);

            return $response->successful();
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Fetch current metadata (title, artist, listeners).
     */
    public function fetchMetadata(string $apiBaseUrl, string $stationIdentifier): MetadataInfo
    {
        $title = null;
        $artist = null;
        $listeners = 0;

        $apiBaseUrl = rtrim($apiBaseUrl, '/');

        if (! empty($apiBaseUrl)) {
            $mountClean = ltrim($stationIdentifier, '/');
            $endpoints = array_filter([
                $apiBaseUrl.'/api/nowplaying',
                $apiBaseUrl.'/nowplaying',
                $apiBaseUrl.'/api/v1/nowplaying',
                $mountClean ? $apiBaseUrl."/api/station/{$mountClean}/nowplaying" : null,
            ]);

            foreach ($endpoints as $endpoint) {
                try {
                    $response = Http::connectTimeout(0.3)
                        ->timeout(0.5)
                        ->withHeaders(['Accept' => 'application/json'])
                        ->get($endpoint);

                    if ($response->successful()) {
                        $data = $response->json();
                        if (! empty($data)) {
                            $rawTitle = $data['title'] ?? null;
                            $rawArtist = $data['artist'] ?? null;
                            $rawText = $data['text'] ?? null;

                            if ($rawTitle && $rawArtist) {
                                $title = $rawTitle;
                                $artist = $rawArtist;
                            } elseif ($rawText) {
                                if (Str::contains($rawText, ' - ')) {
                                    [$artist, $title] = explode(' - ', $rawText, 2);
                                } else {
                                    $title = $rawText;
                                }
                            } elseif ($rawTitle) {
                                if (Str::contains($rawTitle, ' - ')) {
                                    [$artist, $title] = explode(' - ', $rawTitle, 2);
                                } else {
                                    $title = $rawTitle;
                                }
                            }

                            if ($title || $artist) {
                                break;
                            }
                        }
                    } else {
                        // If host returns 404 or client error, API is not supported on this domain — break early
                        break;
                    }
                } catch (\Throwable) {
                    // Fail silent, break early on network failure
                    break;
                }
            }

            // Fetch listeners count
            try {
                $listenerEndpoints = array_filter([
                    $apiBaseUrl.'/api/listeners',
                    $apiBaseUrl.'/listeners',
                    $mountClean ? $apiBaseUrl."/api/station/{$mountClean}/listeners" : null,
                ]);

                foreach ($listenerEndpoints as $endpoint) {
                    $response = Http::connectTimeout(0.3)
                        ->timeout(0.5)
                        ->withHeaders(['Accept' => 'application/json'])
                        ->get($endpoint);

                    if ($response->successful()) {
                        $data = $response->json();
                        if (isset($data['listeners']) && is_numeric($data['listeners'])) {
                            $listeners = (int) $data['listeners'];
                            break;
                        }
                    } else {
                        break;
                    }
                }
            } catch (\Throwable) {
                // Fail silent
            }
        }

        if ($title || $artist) {
            return new MetadataInfo(
                title: trim($title ?? 'Station Stream'),
                artist: trim($artist ?? 'Live Feed'),
                listeners: $listeners
            );
        }

        // Generic fallback when no API endpoint responds — return empty string to trigger stream ICY extraction
        return new MetadataInfo(
            title: '',
            artist: '',
            listeners: $listeners
        );
    }

    /**
     * Fetch health status.
     */
    public function fetchHealth(string $apiBaseUrl, string $stationIdentifier, string $streamUrl): HealthInfo
    {
        $isStreamUp = false;
        try {
            $response = Http::connectTimeout(2)->timeout(3)->head($streamUrl);
            $isStreamUp = $response->successful() || $response->redirect();
        } catch (\Throwable) {
            try {
                $response = Http::connectTimeout(2)->timeout(3)->withHeaders(['Range' => 'bytes=0-100'])->get($streamUrl);
                $isStreamUp = $response->successful() || $response->redirect();
            } catch (\Throwable) {
                $isStreamUp = false;
            }
        }

        return new HealthInfo(
            status: $isStreamUp ? 'healthy' : 'offline',
            message: $isStreamUp ? 'Revma stream is healthy.' : 'Revma stream unreachable.',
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
        $scheme = $parsed['scheme'] ?? 'https';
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
     * Fetch requestable songs (Not supported by Revma out-of-the-box).
     */
    public function fetchRequestableSongs(string $apiBaseUrl, string $stationIdentifier): array
    {
        return [];
    }

    /**
     * Submit song request (Not supported by Revma out-of-the-box).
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
                ->withHeaders(['Icy-MetaData' => '1', 'User-Agent' => 'VLC/3.0.18'])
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
