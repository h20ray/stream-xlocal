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
        $name = 'Manual Stream';
        $codec = 'mp3';
        $bitrate = 128;
        $genre = null;
        $supportsMetadata = true;

        try {
            $opts = [
                'http' => [
                    'method' => 'GET',
                    'header' => "Icy-MetaData: 1\r\nUser-Agent: Mozilla/5.0",
                    'timeout' => 4,
                    'follow_location' => 1,
                ],
            ];
            $context = stream_context_create($opts);
            $stream = @fopen($url, 'r', false, $context);
            if ($stream) {
                $metaData = stream_get_meta_data($stream);
                $wrapperData = $metaData['wrapper_data'] ?? [];
                fclose($stream);

                foreach ($wrapperData as $header) {
                    if (stripos($header, 'icy-name:') === 0) {
                        $parts = explode(':', $header, 2);
                        if (! empty($parts[1])) {
                            $name = trim($parts[1]);
                        }
                    } elseif (stripos($header, 'icy-genre:') === 0) {
                        $parts = explode(':', $header, 2);
                        if (! empty($parts[1])) {
                            $genre = trim($parts[1]);
                        }
                    } elseif (stripos($header, 'content-type:') === 0) {
                        $parts = explode(':', $header, 2);
                        $mime = strtolower(trim($parts[1] ?? ''));
                        if (str_contains($mime, 'aac')) {
                            $codec = 'aac';
                        } elseif (str_contains($mime, 'ogg')) {
                            $codec = 'ogg';
                        }
                    } elseif (stripos($header, 'icy-audio-info:') === 0) {
                        if (preg_match('/bitrate=(\d+)/i', $header, $matches)) {
                            $bitrate = (int) $matches[1];
                        }
                    }
                }
            }
        } catch (\Throwable) {
            // fallback defaults
        }

        return new DiscoveryResult(
            name: $name,
            streamUrl: $url,
            codec: $codec,
            bitrate: $bitrate,
            mountName: null,
            apiBaseUrl: null,
            stationIdentifier: null,
            supportsMetadata: $supportsMetadata,
            supportsHistory: true,
            supportsListeners: false,
            supportsArtwork: true,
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
