<?php

namespace Modules\Radio\Services;

class UrlNormalizationService
{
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
