<?php

namespace Modules\Radio\Services;

class UrlNormalizationService
{
    /**
     * Known dynamic/ephemeral parameters attached to CDN streams (Revma, Icecast, Shoutcast, Triton, etc.).
     *
     * @var array<int, string>
     */
    protected array $ephemeralParams = [
        'rj-tok',
        'rj-ttl',
        'token',
        'tokens',
        'expires',
        'expire',
        'ttl',
        'cb',
        'cachebuster',
        'session',
        'session_id',
        '_',
    ];

    /**
     * Clean and normalize a station/API URL.
     */
    public function normalize(string $url): string
    {
        $url = trim($url);

        // Add default schema if missing
        if (! preg_match('~^(?:f|ht)tps?://~i', $url)) {
            $url = 'http://'.$url;
        }

        $parsed = parse_url($url);
        $scheme = $parsed['scheme'] ?? 'http';
        $host = $parsed['host'] ?? '';
        $port = isset($parsed['port']) ? ':'.$parsed['port'] : '';

        // Handle trailing slashes
        return rtrim($scheme.'://'.$host.$port, '/');
    }

    /**
     * Clean and normalize a stream URL, stripping ephemeral session/security tokens.
     */
    public function normalizeStreamUrl(string $url): string
    {
        $url = trim($url);

        if (! preg_match('~^(?:f|ht)tps?://~i', $url)) {
            $url = 'http://'.$url;
        }

        $parsed = parse_url($url);
        if (! $parsed || empty($parsed['host'])) {
            return $url;
        }

        $scheme = $parsed['scheme'] ?? 'http';
        $host = $parsed['host'];
        $port = isset($parsed['port']) ? ':'.$parsed['port'] : '';
        $path = $parsed['path'] ?? '';

        // Smart replace AzuraCast public page URL to direct listen stream URL:
        // e.g. /public/pjkt or /public/redsoul_radio/embed -> /listen/{shortcode}/radio.mp3
        if (preg_match('~^/public/([^/]+)(?:/.*)?$~i', $path, $matches)) {
            $shortcode = $matches[1];
            $path = '/listen/'.$shortcode.'/radio.mp3';
        }

        $cleanUrl = $scheme.'://'.$host.$port.$path;

        if (! empty($parsed['query'])) {
            parse_str($parsed['query'], $queryParams);

            $filteredParams = [];
            foreach ($queryParams as $key => $value) {
                if (! in_array(strtolower((string) $key), $this->ephemeralParams, true)) {
                    $filteredParams[$key] = $value;
                }
            }

            if (! empty($filteredParams)) {
                $cleanUrl .= '?'.http_build_query($filteredParams);
            }
        }

        return $cleanUrl;
    }

    /**
     * Parse the path to check if a specific stream mount/slug is defined.
     */
    public function extractSlug(string $url): ?string
    {
        $path = parse_url($url, PHP_URL_PATH) ?? '';
        $segments = array_values(array_filter(explode('/', $path)));

        // Look for common keywords to find the identifier segment
        foreach ($segments as $index => $segment) {
            if (in_array(strtolower($segment), ['public', 'listen', 'radio', 'station'], true)) {
                if (isset($segments[$index + 1])) {
                    return $segments[$index + 1];
                }
            }
        }

        if (! empty($segments)) {
            // Take the last path segment (strip extension if any)
            $last = end($segments);

            return pathinfo($last, PATHINFO_FILENAME);
        }

        return null;
    }
}
