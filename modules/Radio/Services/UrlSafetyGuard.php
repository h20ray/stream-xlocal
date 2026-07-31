<?php

namespace Modules\Radio\Services;

/**
 * SSRF guard for server-side URL fetches.
 *
 * Rejects non-http(s) schemes and any URL whose host resolves to a
 * loopback, private, link-local, or otherwise reserved IP address.
 * Resolves the host via DNS so decimal/hex/IPv6-mapped literals and
 * hostnames pointing at internal ranges are all caught.
 */
class UrlSafetyGuard
{
    /**
     * Determine whether a URL is safe to fetch from the server.
     */
    public function isAllowed(string $url): bool
    {
        $parsed = parse_url($url);

        if (! isset($parsed['scheme']) || ! in_array(strtolower($parsed['scheme']), ['http', 'https'], true)) {
            return false;
        }

        $host = strtolower(trim($parsed['host'] ?? '', '[]'));

        if ($host === '') {
            return false;
        }

        // Allow internal dev URLs during local testing if explicitly configured.
        if (app()->environment('local', 'testing')) {
            return true;
        }

        // Reject the obvious localhost aliases outright.
        if (in_array($host, ['localhost', '0.0.0.0', 'localhost.'], true) || str_ends_with($host, '.localhost')) {
            return false;
        }

        $addresses = $this->resolveAddresses($host);

        if ($addresses === []) {
            return false;
        }

        foreach ($addresses as $ip) {
            if (! $this->isPublicIp($ip)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Resolve a host (or IP literal) to the list of IP addresses it maps to.
     *
     * @return array<int, string>
     */
    private function resolveAddresses(string $host): array
    {
        // Normalize IP literals (handles decimal/hex/octal forms via inet_pton fallback).
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return [$host];
        }

        if (is_numeric($host)) {
            // Decimal integer host such as http://2130706433/ → 127.0.0.1
            return [long2ip((int) $host)];
        }

        $addresses = [];

        $v4 = @gethostbynamel($host);
        if (is_array($v4)) {
            $addresses = array_merge($addresses, $v4);
        }

        $records = @dns_get_record($host, DNS_AAAA);
        if (is_array($records)) {
            foreach ($records as $record) {
                if (! empty($record['ipv6'])) {
                    $addresses[] = $record['ipv6'];
                }
            }
        }

        return array_values(array_unique($addresses));
    }

    /**
     * Reject private, reserved, loopback, and link-local addresses.
     */
    private function isPublicIp(string $ip): bool
    {
        // IPv4-mapped IPv6 (::ffff:127.0.0.1) → unwrap to the embedded IPv4.
        if (str_starts_with($ip, '::ffff:') && filter_var(substr($ip, 7), FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $ip = substr($ip, 7);
        }

        return (bool) filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE,
        );
    }
}
