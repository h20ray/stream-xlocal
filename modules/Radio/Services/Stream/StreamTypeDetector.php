<?php

namespace Modules\Radio\Services\Stream;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Modules\Radio\Contracts\StreamHeaderProbe;
use Modules\Radio\DTO\StreamDetection;
use Modules\Radio\Services\StreamIcyProbe;
use Modules\Radio\Services\UrlSafetyGuard;

/**
 * Fingerprints a stream URL: which server software is behind it, which codec
 * and bitrate it advertises, and whether the URL is actually a playlist
 * (.pls / .m3u) that must be resolved to the real mount URL first.
 *
 * The detector performs at most a handful of bounded header probes and small
 * playlist fetches — it never reads the audio body — so it is safe to run
 * inside discovery and submission flows.
 */
class StreamTypeDetector
{
    /** Max redirects a playlist may chain through before we give up. */
    private const MAX_PLAYLIST_HOPS = 2;

    private const PLAYLIST_CONTENT_TYPES = [
        'audio/x-scpls',
        'application/pls+xml',
        'audio/x-mpegurl',
        'audio/mpegurl',
        'application/xspf+xml',
    ];

    private const HLS_CONTENT_TYPES = [
        'application/vnd.apple.mpegurl',
        'application/x-mpegurl',
    ];

    public function __construct(
        private readonly StreamHeaderProbe $probe = new StreamIcyProbe,
        private readonly UrlSafetyGuard $urlSafety = new UrlSafetyGuard,
    ) {}

    /**
     * Detect the stream type behind a URL.
     *
     * Never throws for network reasons — unreachable URLs yield a detection
     * with `isReachable = false` so callers can decide how to proceed.
     */
    public function detect(string $url): StreamDetection
    {
        $detection = new StreamDetection(url: $url);

        $detection = $this->detectUrl($detection, $url, hop: 0);

        // Shoutcast v2 servers answer plain HTTP without icy-* headers on the
        // stream; ask the v2 JSON stats endpoint before declaring the server
        // unknown.
        if ($detection->isReachable && $detection->server === StreamDetection::SERVER_UNKNOWN) {
            $detection = $this->detectShoutcastV2($detection);
        }

        $detection->providerHint = StreamDetection::providerHintForServer($detection->server);

        return $detection;
    }

    private function detectUrl(StreamDetection $detection, string $url, int $hop): StreamDetection
    {
        $response = $this->probe->probeHeaders($url);

        if ($response === null || $response['status'] === null) {
            return $detection;
        }

        $headers = $response['headers'];
        $detection->status = $response['status'];
        $contentType = strtolower(trim(explode(';', $headers['content-type'] ?? '', 2)[0]));
        $detection->contentType = $contentType !== '' ? $contentType : null;

        if (! in_array($detection->status, [200, 206], true)) {
            return $detection;
        }

        $detection->isReachable = true;

        // HLS playlists: flag them — the web player cannot resolve segment
        // playlists, and there is no single "stream URL" behind a variant
        // playlist worth chasing.
        if (in_array($contentType, self::HLS_CONTENT_TYPES, true)
            || str_ends_with(strtolower((string) parse_url($url, PHP_URL_PATH)), '.m3u8')) {
            $detection->isHls = true;

            return $detection;
        }

        // Non-HLS playlists (.pls / .m3u) point at the real mount URL —
        // resolve the first entry and fingerprint that instead.
        if ($this->isPlaylistResponse($contentType, $url)) {
            $detection->isPlaylist = true;

            if ($hop < self::MAX_PLAYLIST_HOPS) {
                $entry = $this->resolvePlaylistEntry($url);
                if ($entry !== null && $entry !== $url && $this->urlSafety->isAllowed($entry)) {
                    $detection->resolvedUrl = $entry;

                    return $this->detectUrl($detection, $entry, $hop + 1);
                }
            }

            return $detection;
        }

        return $this->applyIcyHeaders($detection, $headers, $url, $response['is_icy_status']);
    }

    private function isPlaylistResponse(string $contentType, string $url): bool
    {
        if (in_array($contentType, self::PLAYLIST_CONTENT_TYPES, true)) {
            return true;
        }

        $path = strtolower((string) parse_url($url, PHP_URL_PATH));

        return str_ends_with($path, '.pls') || str_ends_with($path, '.m3u');
    }

    /**
     * Fingerprint the server software from the final response headers.
     */
    /**
     * Fingerprint the server software from the final response headers.
     *
     * @param  array<string, string>  $headers
     */
    private function applyIcyHeaders(StreamDetection $detection, array $headers, string $url, bool $isIcyStatus): StreamDetection
    {
        $server = StreamDetection::SERVER_UNKNOWN;

        if ($isIcyStatus) {
            // "ICY 200 OK" status line — definitive Shoutcast v1.
            $server = StreamDetection::SERVER_SHOUTCAST;
        }

        $notice = strtolower($headers['icy-notice1'] ?? ($headers['icy-notice2'] ?? ''));
        if (str_contains($notice, 'shoutcast')) {
            $server = StreamDetection::SERVER_SHOUTCAST;
        } elseif (str_contains($notice, 'icecast') || str_contains(strtolower($headers['server'] ?? ''), 'icecast')) {
            $server = StreamDetection::SERVER_ICECAST;
        }

        $detection->server = $server;

        $path = (string) parse_url($url, PHP_URL_PATH);
        if ($path !== '' && $path !== '/') {
            $detection->mountName = rtrim($path, '/');
        }

        $detection->name = $headers['icy-name'] ?? null;
        $detection->genre = $headers['icy-genre'] ?? null;
        $detection->description = $headers['icy-description'] ?? null;
        $detection->website = $headers['icy-url'] ?? null;

        $audioInfo = $headers['icy-audio-info'] ?? '';
        if (preg_match('/bitrate=(\d+)/', $audioInfo, $matches)) {
            $detection->bitrate = (int) $matches[1];
        } elseif (! empty($headers['icy-br'])) {
            $detection->bitrate = (int) $headers['icy-br'];
        }

        $detection->codec = StreamIcyProbe::codecFromContentType($detection->contentType ?? '');

        return $detection;
    }

    /**
     * Ask a likely Shoutcast v2 server for its JSON stats. A reachable
     * /stats?json=1 payload is strong evidence of Shoutcast v2 and provides
     * the station name without any icy headers.
     */
    private function detectShoutcastV2(StreamDetection $detection): StreamDetection
    {
        $parts = parse_url($detection->url);
        if ($parts === false || empty($parts['host'])) {
            return $detection;
        }

        $base = ($parts['scheme'] ?? 'http').'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');

        try {
            $response = Http::timeout(2)->connectTimeout(1)->get($base.'/stats', ['json' => 1]);
        } catch (\Throwable) {
            return $detection;
        }

        if (! $response->successful()) {
            return $detection;
        }

        $data = $response->json();
        if (! is_array($data) || (! isset($data['stationtitle']) && ! isset($data['currentlisteners']))) {
            return $detection;
        }

        $detection->server = StreamDetection::SERVER_SHOUTCAST_V2;
        $detection->name ??= $data['stationtitle'] ?? null;
        $detection->genre ??= $data['stationgenre'] ?? null;
        $detection->bitrate ??= isset($data['bitrate']) ? (int) $data['bitrate'] : null;
        $detection->codec ??= 'aac';

        return $detection;
    }

    /**
     * Fetch a playlist document and return its first stream entry, resolved
     * against the playlist URL.
     */
    private function resolvePlaylistEntry(string $url): ?string
    {
        $currentUrl = $url;
        $body = null;

        for ($hop = 0; $hop <= 5; $hop++) {
            if (! $this->urlSafety->isAllowed($currentUrl)) {
                return null;
            }

            try {
                $response = Http::timeout(3)
                    ->connectTimeout(2)
                    ->withOptions(['allow_redirects' => false])
                    ->get($currentUrl);
            } catch (\Throwable $e) {
                Log::info('StreamTypeDetector: playlist fetch failed', ['error' => $e->getMessage()]);

                return null;
            }

            if ($response->status() >= 300 && $response->status() < 400) {
                $location = trim((string) $response->header('Location'));
                if ($location === '') {
                    return null;
                }
                $currentUrl = $this->absoluteUrl($location, $currentUrl);

                continue;
            }

            if (! $response->successful()) {
                return null;
            }

            $body = trim($response->body());
            break;
        }

        if ($body === null || $body === '') {
            return null;
        }

        $entry = null;

        if (str_starts_with($body, '[playlist]')) {
            // PLS format — first FileN entry wins.
            if (preg_match('/^File\d+\s*=\s*(.+)$/mi', $body, $matches)) {
                $entry = trim($matches[1]);
            }
        } else {
            // M3U / M3U8 / XSPF-ish text: first non-comment, non-empty line.
            foreach (preg_split('/\R/', $body) ?: [] as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#')) {
                    continue;
                }
                $entry = $line;
                break;
            }
        }

        if ($entry === null || $entry === '') {
            return null;
        }

        return $this->absoluteUrl($entry, $url);
    }

    private function absoluteUrl(string $entry, string $baseUrl): string
    {
        if (str_starts_with($entry, 'http://') || str_starts_with($entry, 'https://')) {
            return $entry;
        }

        $parts = parse_url($baseUrl);
        if ($parts === false || empty($parts['host'])) {
            return $entry;
        }

        $base = ($parts['scheme'] ?? 'http').'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');

        if (str_starts_with($entry, '/')) {
            return $base.$entry;
        }

        $path = isset($parts['path']) ? preg_replace('/\/[^\/]*$/', '', $parts['path']) : '';
        $base .= $path ?? '';

        return $base.'/'.$entry;
    }
}
