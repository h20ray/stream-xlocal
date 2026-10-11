<?php

namespace Modules\Radio\Providers\AzuraCast;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Modules\Radio\Contracts\ProviderContract;
use Modules\Radio\DTO\DiscoveryResult;
use Modules\Radio\DTO\HealthInfo;
use Modules\Radio\DTO\ListenersInfo;
use Modules\Radio\DTO\MetadataInfo;
use Modules\Radio\Services\Stream\StreamHealthCheck;
use Modules\Radio\Services\UrlNormalizationService;

class AzuraCastProvider implements ProviderContract
{
    /**
     * Attempt automatic station discovery from a URL.
     */
    public function discover(string $url): DiscoveryResult
    {
        $normalizedBase = $this->normalizeUrl($url);

        // Extract possible station identifier from path (e.g. /public/my-radio -> my-radio)
        $path = parse_url($url, PHP_URL_PATH) ?? '';
        $pathSegments = array_values(array_filter(explode('/', $path)));
        $slugCandidate = null;

        // Common AzuraCast URL patterns: /public/{shortcode}, /listen/{shortcode}, /radio/{shortcode}
        foreach ($pathSegments as $index => $segment) {
            if (in_array($segment, ['public', 'listen', 'radio', 'station'], true)) {
                if (isset($pathSegments[$index + 1])) {
                    $slugCandidate = $pathSegments[$index + 1];
                    break;
                }
            }
        }

        // If no explicit public path segment found, take the last segment that is not an extension
        if (! $slugCandidate && ! empty($pathSegments)) {
            $last = end($pathSegments);
            $slugCandidate = Str::before($last, '.');
        }

        try {
            // Make a request to the global nowplaying endpoint
            $response = Http::connectTimeout(1)
                ->timeout(2)
                ->get($normalizedBase.'/api/nowplaying');

            if ($response->failed()) {
                throw new \Exception('Reachable host, but /api/nowplaying request failed with status: '.$response->status());
            }

            $stations = $response->json();
            if (! is_array($stations)) {
                throw new \Exception('Invalid JSON format received from nowplaying API.');
            }

            $matchedStation = null;
            $availableStations = [];

            foreach ($stations as $data) {
                $stationData = $data['station'] ?? [];
                $shortcode = $stationData['shortcode'] ?? '';
                $id = (string) ($stationData['id'] ?? '');
                $name = $stationData['name'] ?? '';

                $availableStations[] = [
                    'id' => $id,
                    'name' => $name,
                    'shortcode' => $shortcode,
                ];

                // Attempt matching
                if ($slugCandidate) {
                    $slug = Str::slug($slugCandidate);
                    if (Str::slug($shortcode) === $slug || Str::slug($id) === $slug || Str::slug($name) === $slug) {
                        $matchedStation = $data;
                    }
                }

                // If only one station exists on the instance, auto-match it if no matching candidate was found
                if (count($stations) === 1 && ! $matchedStation) {
                    $matchedStation = $data;
                }
            }

            if (! $matchedStation) {
                // Return detected stations so the user can select one
                return new DiscoveryResult(
                    name: 'Reachable AzuraCast Host',
                    streamUrl: '',
                    apiBaseUrl: $normalizedBase,
                    availableStations: $availableStations
                );
            }

            // Extract station details from match
            $station = $matchedStation['station'];
            $nowPlaying = $matchedStation['now_playing'] ?? [];
            $mounts = $station['mounts'] ?? [];

            // Find default mount or first mount
            $selectedMount = null;
            foreach ($mounts as $mount) {
                if ($mount['is_default'] ?? false) {
                    $selectedMount = $mount;
                    break;
                }
            }
            if (! $selectedMount && ! empty($mounts)) {
                $selectedMount = $mounts[0];
            }

            $streamUrl = $selectedMount['url'] ?? ($station['listen_url'] ?? $url);
            if (! preg_match('~^(?:f|ht)tps?://~i', $streamUrl)) {
                $streamUrl = rtrim($normalizedBase, '/').'/'.ltrim($streamUrl, '/');
            }
            $streamUrl = (new UrlNormalizationService)->normalizeStreamUrl($streamUrl);
            $mountName = $selectedMount['path'] ?? ($selectedMount['name'] ?? null);
            $codec = $selectedMount['format'] ?? 'mp3';
            $bitrate = $selectedMount['bitrate'] ?? 128;

            $supportsRequests = $station['requests_enabled'] ?? false;

            return new DiscoveryResult(
                name: $station['name'] ?? 'AzuraCast Station',
                streamUrl: $streamUrl,
                codec: $codec,
                bitrate: $bitrate,
                mountName: $mountName,
                apiBaseUrl: $normalizedBase,
                stationIdentifier: $station['shortcode'] ?? (string) ($station['id'] ?? ''),
                supportsMetadata: true,
                supportsHistory: true,
                supportsListeners: true,
                supportsArtwork: true,
                supportsRequests: $supportsRequests,
                availableStations: $availableStations
            );

        } catch (\Throwable $e) {
            throw new \Exception('AzuraCast Auto-Discovery failed: '.$e->getMessage(), 0, $e);
        }
    }

    /**
     * Validate connectivity and settings.
     */
    public function validate(string $url): bool
    {
        try {
            $normalized = $this->normalizeUrl($url);
            $response = Http::timeout(4)->connectTimeout(2)->get($normalized.'/api/nowplaying');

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
            $base = rtrim($apiBaseUrl, '/');
            $url = (! empty($stationIdentifier) && $stationIdentifier !== 'nowplaying')
                ? sprintf('%s/api/nowplaying/%s', $base, urlencode($stationIdentifier))
                : sprintf('%s/api/nowplaying', $base);

            $response = Http::connectTimeout(1)
                ->timeout(2)
                ->get($url)
                ->throw();

            $data = $response->json();

            // If $data is a list of stations, find matching station or default to first
            if (is_array($data) && array_is_list($data)) {
                $matched = null;
                foreach ($data as $stItem) {
                    $stInfo = $stItem['station'] ?? [];
                    if (($stInfo['shortcode'] ?? '') === $stationIdentifier || (string) ($stInfo['id'] ?? '') === $stationIdentifier) {
                        $matched = $stItem;
                        break;
                    }
                }
                $data = $matched ?? ($data[0] ?? []);
            }

            $nowPlaying = $data['now_playing'] ?? [];
            $song = $nowPlaying['song'] ?? [];

            $rawListeners = $data['listeners']['total'] ?? $data['listeners'] ?? $data['listeners_count'] ?? 0;
            $listeners = is_numeric($rawListeners) ? (int) $rawListeners : 0;

            $title = $song['title'] ?? $data['title'] ?? $data['song'] ?? null;
            $artist = $song['artist'] ?? $data['artist'] ?? null;
            $album = $song['album'] ?? $data['album'] ?? null;
            $artworkUrl = $song['art'] ?? $data['artwork_url'] ?? $data['art'] ?? null;

            if (! empty($title) && empty($artist) && str_contains($title, ' - ')) {
                [$artist, $title] = explode(' - ', $title, 2);
            }

            // Extract timing: AzuraCast provides played_at (Unix timestamp) and duration (seconds)
            $playedAt = isset($nowPlaying['played_at']) ? (int) $nowPlaying['played_at'] : null;
            $duration = isset($nowPlaying['duration']) ? (int) $nowPlaying['duration'] : null;

            // Fallback: if played_at is missing but elapsed is available, compute it
            if ($playedAt === null && isset($nowPlaying['elapsed'])) {
                $playedAt = time() - (int) $nowPlaying['elapsed'];
            }

            // Normalize history list
            $history = [];
            $songHistory = $data['song_history'] ?? [];
            foreach (array_slice($songHistory, 0, 5) as $histItem) {
                $historySong = $histItem['song'] ?? [];
                if (! empty($historySong['title'])) {
                    $history[] = [
                        'title' => $historySong['title'],
                        'artist' => $historySong['artist'] ?? '',
                        'played_at' => $histItem['played_at'] ?? time(),
                    ];
                }
            }

            return new MetadataInfo(
                title: $title,
                artist: $artist,
                listeners: $listeners,
                artworkUrl: $artworkUrl,
                historyJson: $history,
                album: $album,
                playedAt: $playedAt,
                duration: $duration,
            );
        } catch (\Throwable $e) {
            return new MetadataInfo(
                title: '',
                artist: '',
                listeners: 0
            );
        }
    }

    /**
     * Fetch health status.
     */
    public function fetchHealth(string $apiBaseUrl, string $stationIdentifier, string $streamUrl): HealthInfo
    {
        $isApiUp = true;
        $isStreamUp = true;
        $score = 100;
        $messages = [];

        // 1. Check API Reachability
        try {
            $base = rtrim($apiBaseUrl, '/');
            $url = (! empty($stationIdentifier) && $stationIdentifier !== 'nowplaying')
                ? sprintf('%s/api/nowplaying/%s', $base, urlencode($stationIdentifier))
                : sprintf('%s/api/nowplaying', $base);
            $apiResponse = Http::timeout(3)->connectTimeout(2)->get($url);
            if ($apiResponse->failed()) {
                $score -= 30;
                $messages[] = 'API responded with status: '.$apiResponse->status();
                $isApiUp = false;
            }
        } catch (\Throwable $e) {
            $score -= 50;
            $messages[] = 'API connection failed: '.$e->getMessage();
            $isApiUp = false;
        }

        // 2. Check Stream Reachability (bounded ranged GET with content-type
        // validation — HEAD alone can miss streams that reject HEAD, and a
        // plain GET would hang on endless audio)
        try {
            $streamCheck = app(StreamHealthCheck::class)->check($streamUrl);

            if (! $streamCheck['up']) {
                $score -= 40;
                $messages[] = 'Stream endpoint unreachable'.($streamCheck['status'] !== null ? ' (status '.$streamCheck['status'].')' : '').
                    ($streamCheck['message'] !== null ? ': '.$streamCheck['message'] : '');
                $isStreamUp = false;
            }
        } catch (\Throwable $e) {
            $score -= 50;
            $messages[] = 'Stream connection failed: '.$e->getMessage();
            $isStreamUp = false;
        }

        // 3. SSL validation: the connection attempts above already exercise TLS — a
        // failure would have thrown in steps 1 or 2, so no extra check is needed here.

        $score = max(0, $score);
        $status = 'healthy';
        if ($score <= 50) {
            $status = 'offline';
        } elseif ($score < 100) {
            $status = 'warning';
        }

        $message = empty($messages) ? 'Station is healthy.' : implode(' | ', $messages);

        return new HealthInfo(
            status: $status,
            message: $message,
            score: $score,
            isStreamUp: $isStreamUp,
            isApiUp: $isApiUp
        );
    }

    /**
     * Fetch listeners count.
     */
    public function fetchListeners(string $apiBaseUrl, string $stationIdentifier): ListenersInfo
    {
        $meta = $this->fetchMetadata($apiBaseUrl, $stationIdentifier);

        return new ListenersInfo($meta->listeners);
    }

    /**
     * Normalize host URLs (extract protocol, host, port).
     */
    public function normalizeUrl(string $url): string
    {
        $parsed = parse_url($url);
        $scheme = $parsed['scheme'] ?? 'http';
        $host = $parsed['host'] ?? '';
        $port = isset($parsed['port']) ? ':'.$parsed['port'] : '';

        if (empty($host)) {
            // If the URL is completely unparseable, return it with a protocol
            $trimmed = trim($url);
            if ($trimmed === '') {
                return $url;
            }

            $parts = explode('/', $trimmed);
            $host = $parts[0];

            return 'http://'.$host;
        }

        return $scheme.'://'.$host.$port;
    }

    /**
     * Find standard stream mount name from a URL.
     */
    public function findMount(string $url): ?string
    {
        $path = parse_url($url, PHP_URL_PATH);
        if (! $path) {
            return null;
        }

        // If the path ends with a standard audio extension, extract it
        if (preg_match('/(\/[a-zA-Z0-9_\-\.]+)/', $path, $matches)) {
            $segment = $matches[1];
            if (Str::contains($segment, '.')) {
                return $segment;
            }
        }

        return null;
    }

    /**
     * Fetch requestable songs from AzuraCast.
     */
    public function fetchRequestableSongs(string $apiBaseUrl, string $stationIdentifier): array
    {
        try {
            $url = sprintf('%s/api/station/%s/requests', rtrim($apiBaseUrl, '/'), urlencode($stationIdentifier));
            $response = Http::timeout(config('radio.request_timeout', 5))
                ->connectTimeout(3)
                ->get($url);

            if ($response->failed()) {
                return [];
            }

            $list = $response->json();
            if (! is_array($list)) {
                return [];
            }

            // Map standard keys
            return array_map(function ($item) {
                $song = $item['song'] ?? [];

                return [
                    'request_id' => $item['request_id'] ?? ($item['id'] ?? ''),
                    'request_url' => $item['request_url'] ?? '',
                    'title' => $song['title'] ?? 'Unknown Title',
                    'artist' => $song['artist'] ?? 'Unknown Artist',
                    'album' => $song['album'] ?? '',
                    'art' => $song['art'] ?? null,
                ];
            }, $list);
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Submit a song request to AzuraCast.
     */
    public function submitSongRequest(string $apiBaseUrl, string $stationIdentifier, string $requestId): bool
    {
        try {
            // AzuraCast endpoints can accept request_id in url: POST /api/station/{station_id}/request/{request_id}
            $url = sprintf(
                '%s/api/station/%s/request/%s',
                rtrim($apiBaseUrl, '/'),
                urlencode($stationIdentifier),
                urlencode($requestId)
            );

            $rawUa = request()->userAgent() ?? '';
            $isBot = empty($rawUa) || preg_match('/(bot|crawler|spider|slurp|headless|electron|postman|curl|wget|python|guzzle|undici|node|axios)/i', $rawUa);
            $safeUa = $isBot
                ? 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36'
                : $rawUa;

            $headers = [
                'Accept' => 'application/json',
                'User-Agent' => $safeUa,
            ];

            $clientIp = request()->ip();
            if ($clientIp && ! in_array($clientIp, ['127.0.0.1', '::1'], true)) {
                $headers['X-Forwarded-For'] = $clientIp;
                $headers['X-Real-IP'] = $clientIp;
            }

            $response = Http::timeout(config('radio.request_timeout', 5))
                ->connectTimeout(3)
                ->withHeaders($headers)
                ->post($url);

            return $response->successful();
        } catch (\Throwable) {
            return false;
        }
    }
}
