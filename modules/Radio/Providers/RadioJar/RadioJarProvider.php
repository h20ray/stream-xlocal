<?php

namespace Modules\Radio\Providers\RadioJar;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Modules\Radio\Contracts\ProviderContract;
use Modules\Radio\DTO\DiscoveryResult;
use Modules\Radio\DTO\HealthInfo;
use Modules\Radio\DTO\ListenersInfo;
use Modules\Radio\DTO\MetadataInfo;

class RadioJarProvider implements ProviderContract
{
    private const CACHE_TTL = 15;

    private const REQUEST_TIMEOUT = 2;

    /** Primary: www.radiojar.com. */
    private const NOW_PLAYING_URLS = [
        'https://www.radiojar.com/api/stations/%s/now_playing/',
    ];

    /**
     * Attempt automatic station discovery from a RadioJar stream URL.
     */
    public function discover(string $url): DiscoveryResult
    {
        $normalizedBase = $this->normalizeUrl($url);
        $stationId = $this->findMount($url);

        // Probe ICY metadata headers from the stream as fallback
        $icy = $this->probeIcyHeaders($url);

        $codec = $icy['codec'] ?? 'mp3';
        $bitrate = $icy['bitrate'] ?? 128;
        $name = $icy['name'] ?? ($stationId ? 'RadioJar Station '.$stationId : 'RadioJar Stream');

        return new DiscoveryResult(
            name: $name,
            streamUrl: $url,
            codec: $codec,
            bitrate: $bitrate,
            mountName: $stationId ? '/'.$stationId : null,
            apiBaseUrl: 'https://www.radiojar.com',
            stationIdentifier: $stationId ?? '',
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
     * Validate connectivity to stream / API.
     */
    public function validate(string $url): bool
    {
        try {
            $stationId = $this->extractStationId($url);
            if ($stationId) {
                $apiUrl = sprintf(self::NOW_PLAYING_URLS[0], $stationId);
                $response = Http::connectTimeout(2)->timeout(3)->get($apiUrl);
                if ($response->successful()) {
                    return true;
                }
            }

            $response = Http::connectTimeout(2)->timeout(3)->head($url);

            return $response->successful() || $response->redirect();
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Fetch current metadata (title, artist, listeners).
     */
    public function fetchMetadata(string $apiBaseUrl, string $stationIdentifier): MetadataInfo
    {
        $stationId = $this->extractStationId($stationIdentifier);

        if (! $stationId) {
            return new MetadataInfo(title: '', artist: '', listeners: 0);
        }

        $cacheKey = 'radiojar_metadata:'.md5($stationId);
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return new MetadataInfo(
                title: $cached['title'] ?? '',
                artist: $cached['artist'] ?? '',
                listeners: $cached['listeners'] ?? 0
            );
        }

        try {
            $rand = (string) time();
            foreach (self::NOW_PLAYING_URLS as $tpl) {
                $url = sprintf($tpl, $stationId).'?rand='.$rand;
                $response = Http::connectTimeout(2)
                    ->timeout(self::REQUEST_TIMEOUT)
                    ->withoutVerifying()
                    ->get($url);

                if (! $response->successful()) {
                    continue;
                }

                $data = $response->json();
                if (! is_array($data)) {
                    continue;
                }

                $rawTitle = $data['track'] ?? $data['title'] ?? null;
                $rawArtist = $data['artist'] ?? null;

                $title = is_string($rawTitle) ? trim(mb_convert_encoding($rawTitle, 'UTF-8', 'UTF-8')) : null;
                $artist = is_string($rawArtist) ? trim(mb_convert_encoding($rawArtist, 'UTF-8', 'UTF-8')) : null;

                if ($artist === 'Unknown') {
                    $artist = null;
                }

                $listeners = 0;
                foreach (['listeners', 'listener_count', 'listeners_count', 'current_listeners'] as $k) {
                    $v = $data[$k] ?? null;
                    if (is_numeric($v) && (int) $v >= 0) {
                        $listeners = (int) $v;
                        break;
                    }
                }

                if ($title || $artist) {
                    $metadata = [
                        'title' => $title ?? 'RadioJar Stream',
                        'artist' => $artist ?? 'Live Feed',
                        'listeners' => $listeners,
                    ];
                    Cache::put($cacheKey, $metadata, self::CACHE_TTL);

                    return new MetadataInfo(
                        title: $metadata['title'],
                        artist: $metadata['artist'],
                        listeners: $metadata['listeners']
                    );
                }
            }

            // Fallback: Probe ICY stream headers directly if API returned null metadata
            $streamUrl = sprintf('https://stream.radiojar.com/%s', $stationId);
            $icy = $this->probeIcyHeaders($streamUrl);
            if (! empty($icy['name'])) {
                $metadata = [
                    'title' => $icy['name'],
                    'artist' => 'RadioJar Stream',
                    'listeners' => 0,
                ];
                Cache::put($cacheKey, $metadata, self::CACHE_TTL);

                return new MetadataInfo(
                    title: $metadata['title'],
                    artist: $metadata['artist'],
                    listeners: 0
                );
            }
        } catch (\Throwable $e) {
            Log::warning('[RadioJarProvider] Failed to fetch metadata', [
                'station_id' => $stationId,
                'error' => $e->getMessage(),
            ]);
        }

        return new MetadataInfo(title: '', artist: '', listeners: 0);
    }

    /**
     * Fetch health status.
     */
    public function fetchHealth(string $apiBaseUrl, string $stationIdentifier, string $streamUrl): HealthInfo
    {
        $stationId = $this->extractStationId($stationIdentifier ?: $streamUrl);
        $isApiUp = false;

        if ($stationId) {
            try {
                $apiUrl = sprintf(self::NOW_PLAYING_URLS[0], $stationId);
                $response = Http::connectTimeout(2)->timeout(3)->get($apiUrl);
                $isApiUp = $response->successful();
            } catch (\Throwable) {
                $isApiUp = false;
            }
        }

        $isStreamUp = false;
        try {
            $response = Http::connectTimeout(2)->timeout(3)->head($streamUrl);
            $isStreamUp = $response->successful() || $response->redirect();
        } catch (\Throwable) {
            try {
                $response = Http::connectTimeout(2)->timeout(3)->withHeaders(['Range' => 'bytes=0-100'])->get($streamUrl);
                $isStreamUp = $response->successful() || $response->redirect();
            } catch (\Throwable) {
                $isStreamUp = $isApiUp;
            }
        }

        $healthy = $isStreamUp || $isApiUp;

        return new HealthInfo(
            status: $healthy ? 'healthy' : 'offline',
            message: $healthy ? 'RadioJar stream is healthy.' : 'RadioJar stream unreachable.',
            score: $healthy ? 100 : 0,
            isStreamUp: $isStreamUp || $isApiUp,
            isApiUp: $isApiUp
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
        $host = $parsed['host'] ?? 'stream.radiojar.com';

        return $scheme.'://'.$host;
    }

    /**
     * Find station ID from stream URL.
     */
    public function findMount(string $url): ?string
    {
        return $this->extractStationId($url);
    }

    /**
     * Song requests not supported by RadioJar.
     *
     * @return array<int, array<string, mixed>>
     */
    public function fetchRequestableSongs(string $apiBaseUrl, string $stationIdentifier): array
    {
        return [];
    }

    /**
     * Submit song request not supported by RadioJar.
     */
    public function submitSongRequest(string $apiBaseUrl, string $stationIdentifier, string $requestId): bool
    {
        return false;
    }

    /**
     * Extract RadioJar station ID from stream URL or identifier string.
     */
    public function extractStationId(string $input): ?string
    {
        $input = trim($input);
        if (preg_match('/stream\.radiojar\.com\/([a-z0-9]+)/i', $input, $m)) {
            return $m[1];
        }

        if (preg_match('/^[a-z0-9]+$/i', ltrim($input, '/'))) {
            return ltrim($input, '/');
        }

        return null;
    }

    /**
     * Probe ICY headers from a stream URL.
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

            $contentType = $headers['content-type'][0] ?? '';
            if (Str::contains($contentType, 'aac')) {
                $result['codec'] = 'aac';
            } elseif (Str::contains($contentType, 'ogg')) {
                $result['codec'] = 'ogg';
            } elseif (Str::contains($contentType, 'mpeg') || Str::contains($contentType, 'mp3')) {
                $result['codec'] = 'mp3';
            }

            $audioInfo = $headers['icy-audio-info'][0] ?? '';
            if (preg_match('/bitrate=(\d+)/', $audioInfo, $matches)) {
                $result['bitrate'] = (int) $matches[1];
            }

            if (! isset($result['bitrate']) && ! empty($headers['icy-br'][0])) {
                $result['bitrate'] = (int) $headers['icy-br'][0];
            }

            $response->toPsrResponse()->getBody()->close();

            return $result;
        } catch (\Throwable) {
            return [];
        }
    }
}
