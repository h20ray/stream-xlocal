<?php

namespace Modules\Radio\Providers\Manual;

use Illuminate\Support\Facades\Http;
use Modules\Radio\Contracts\ProviderContract;
use Modules\Radio\DTO\DiscoveryResult;
use Modules\Radio\DTO\HealthInfo;
use Modules\Radio\DTO\ListenersInfo;
use Modules\Radio\DTO\MetadataInfo;
use Modules\Radio\Providers\Concerns\ProbesStreamHealth;
use Modules\Radio\Services\Stream\StreamTypeDetector;

class ManualProvider implements ProviderContract
{
    use ProbesStreamHealth;

    /**
     * Attempt automatic station discovery from a URL.
     *
     * Fingerprints the stream (server software, codec, bitrate, playlist
     * resolution) and only claims the URL when the stream actually answers;
     * unreachable URLs throw so the discovery chain never persists guesses.
     */
    public function discover(string $url): DiscoveryResult
    {
        $detection = app(StreamTypeDetector::class)->detect($url);

        if (! $detection->isReachable) {
            throw new \RuntimeException('Manual discovery failed: stream is not reachable.');
        }

        $host = (string) parse_url($detection->resolvedUrl ?? $url, PHP_URL_HOST);
        $hostName = $host !== '' ? (preg_replace('/^www\./', '', $host) ?? $host) : '';
        $name = $detection->name ?? ($hostName !== '' ? ucfirst($hostName) : 'Manual Stream');

        return new DiscoveryResult(
            name: $name,
            streamUrl: $detection->resolvedUrl ?? $url,
            codec: $detection->codec,
            bitrate: $detection->bitrate,
            mountName: $detection->mountName,
            apiBaseUrl: null,
            stationIdentifier: null,
            supportsMetadata: ! $detection->isHls,
            supportsHistory: true,
            supportsListeners: false,
            supportsArtwork: true,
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
     * Fetch current metadata (with optional JSON API endpoint fallback).
     */
    public function fetchMetadata(string $apiBaseUrl, string $stationIdentifier): MetadataInfo
    {
        if (! empty($apiBaseUrl)) {
            $endpoints = [
                rtrim($apiBaseUrl, '/').'/api/nowplaying',
                rtrim($apiBaseUrl, '/').'/nowplaying',
                rtrim($apiBaseUrl, '/').'/api/status',
            ];

            foreach ($endpoints as $endpoint) {
                try {
                    $response = Http::timeout(3)->get($endpoint);
                    if ($response->successful()) {
                        $json = $response->json();
                        if (is_array($json)) {
                            $title = $json['title'] ?? $json['song'] ?? $json['track'] ?? null;
                            $artist = $json['artist'] ?? $json['singer'] ?? null;
                            $text = $json['text'] ?? $json['now_playing'] ?? null;

                            if (! $title && $text) {
                                $parts = explode(' - ', $text, 2);
                                $artist = trim($parts[0] ?? '');
                                $title = trim($parts[1] ?? $text);
                            }

                            $listeners = (int) ($json['listeners'] ?? $json['listeners_count'] ?? $json['connected_clients'] ?? 0);

                            if ($title) {
                                return new MetadataInfo(
                                    title: $title,
                                    artist: ! empty($artist) ? $artist : 'Live Feed',
                                    listeners: $listeners
                                );
                            }
                        }
                    }
                } catch (\Throwable) {
                    // Try next endpoint
                }
            }
        }

        return new MetadataInfo(title: 'Station Stream', artist: 'Live Feed', listeners: 0);
    }

    /**
     * Fetch health status.
     */
    public function fetchHealth(string $apiBaseUrl, string $stationIdentifier, string $streamUrl): HealthInfo
    {
        return $this->healthFromStreamCheck($streamUrl, 'Manual');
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
