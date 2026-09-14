<?php

namespace Modules\Radio\Providers\Shoutcast;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Modules\Radio\Contracts\ProviderContract;
use Modules\Radio\DTO\DiscoveryResult;
use Modules\Radio\DTO\HealthInfo;
use Modules\Radio\DTO\ListenersInfo;
use Modules\Radio\DTO\MetadataInfo;
use Modules\Radio\DTO\StreamDetection;
use Modules\Radio\Providers\Concerns\ProbesStreamHealth;
use Modules\Radio\Services\Stream\StreamTypeDetector;

class ShoutcastProvider implements ProviderContract
{
    use ProbesStreamHealth;

    /**
     * Attempt automatic station discovery from a URL.
     *
     * Only claims a URL when the stream actually fingerprints as Shoutcast
     * (v1 "ICY" status line / notice headers, or a reachable v2
     * /stats?json=1 endpoint). Everything else throws so the discovery
     * chain can move on instead of persisting fabricated data.
     */
    public function discover(string $url): DiscoveryResult
    {
        $detection = app(StreamTypeDetector::class)->detect($url);

        if (! in_array($detection->server, [StreamDetection::SERVER_SHOUTCAST, StreamDetection::SERVER_SHOUTCAST_V2], true)) {
            throw new \RuntimeException('Shoutcast discovery failed: stream did not fingerprint as Shoutcast.');
        }

        $normalizedBase = $this->normalizeUrl($url);
        $mount = $this->findMount($url);
        $sid = $this->findSid($url) ?? '1';

        return new DiscoveryResult(
            name: $detection->name ?? 'Shoutcast Stream',
            streamUrl: $detection->resolvedUrl ?? $url,
            codec: $detection->codec ?? ($detection->server === StreamDetection::SERVER_SHOUTCAST_V2 ? 'aac' : 'mp3'),
            bitrate: $detection->bitrate,
            mountName: $mount,
            apiBaseUrl: $normalizedBase,
            stationIdentifier: $sid,
            supportsMetadata: true,
            supportsHistory: false,
            supportsListeners: true,
            supportsArtwork: false,
            supportsRequests: false,
            availableStations: [],
            genre: $detection->genre,
            description: $detection->description,
            website: $detection->website,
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
            $sid = empty($stationIdentifier) ? 1 : $stationIdentifier;
            $url = rtrim($apiBaseUrl, '/')."/stats?sid={$sid}&json=1";
            $response = Http::connectTimeout(1)->timeout(1.5)->get($url);

            if ($response->successful()) {
                $data = $response->json();
                $title = $data['songtitle'] ?? null;
                $artist = null;

                if ($title && Str::contains($title, ' - ')) {
                    [$artist, $title] = explode(' - ', $title, 2);
                }

                return new MetadataInfo(
                    title: $title ?? 'Unknown',
                    artist: $artist ?? 'Unknown',
                    listeners: (int) ($data['uniqueconsumers'] ?? ($data['currentlisteners'] ?? 0))
                );
            }
        } catch (\Throwable $e) {
            throw new \RuntimeException('Failed to fetch Shoutcast metadata: '.$e->getMessage(), 0, $e);
        }

        throw new \RuntimeException('Failed to fetch Shoutcast metadata: Server returned unsuccessful status code.');
    }

    /**
     * Fetch health status.
     */
    public function fetchHealth(string $apiBaseUrl, string $stationIdentifier, string $streamUrl): HealthInfo
    {
        return $this->healthFromStreamCheck($streamUrl, 'Shoutcast');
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
     * Find the Shoutcast v2 station id (?sid=N) from a URL.
     */
    public function findSid(string $url): ?string
    {
        $query = [];
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        if (isset($query['sid']) && is_string($query['sid']) && $query['sid'] !== '') {
            return $query['sid'];
        }

        return null;
    }

    /**
     * Fetch requestable songs (Not supported by Shoutcast out-of-the-box).
     */
    public function fetchRequestableSongs(string $apiBaseUrl, string $stationIdentifier): array
    {
        return [];
    }

    /**
     * Submit song request (Not supported by Shoutcast out-of-the-box).
     */
    public function submitSongRequest(string $apiBaseUrl, string $stationIdentifier, string $requestId): bool
    {
        return false;
    }
}
