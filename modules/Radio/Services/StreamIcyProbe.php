<?php

declare(strict_types=1);

namespace Modules\Radio\Services;

use Illuminate\Container\Container;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Modules\Radio\Contracts\StreamHeaderProbe;

/**
 * Bounded ICY header probe for live audio streams.
 *
 * Probes a SHOUTcast/Icecast stream URL and extracts the `Icy-*` response
 * headers (name, genre, description, url, codec, bitrate) without downloading
 * the audio body.
 *
 * The probe uses cURL with `CURLOPT_HEADERFUNCTION` (capture headers) and a
 * no-op `CURLOPT_WRITEFUNCTION` (abort the body transfer immediately) so a live
 * stream that never ends cannot pin the request open. `CURLOPT_TIMEOUT` is a
 * hard wall-clock cap that also covers the redirect chain — unlike a streaming
 * `Http::get()` whose body-read phase can outlive its timeout and hold a PHP
 * worker hostage until `max_execution_time` kills it (the cause of intermittent
 * 503s when RadioJar CDN nodes stall).
 *
 * TLS is always verified: the probe fails closed on certificate errors rather
 * than retrying with verification disabled, and every fallback transport keeps
 * peer/hostname verification on. Only http(s) URLs are probed and log lines
 * never include query strings or embedded credentials.
 */
class StreamIcyProbe implements StreamHeaderProbe
{
    private const TIMEOUT = 4;

    private const CONNECT_TIMEOUT = 2;

    private const MAX_REDIRECTS = 5;

    public function __construct(
        private readonly int $timeout = self::TIMEOUT,
        private readonly int $connectTimeout = self::CONNECT_TIMEOUT,
        private readonly int $maxRedirects = self::MAX_REDIRECTS,
    ) {}

    /**
     * Probe a stream URL for ICY headers.
     *
     * @return array{name?: string, genre?: string, description?: string, url?: string, codec?: string, bitrate?: int}
     */
    public function probe(string $url): array
    {
        $response = $this->probeHeaders($url);

        if ($response === null || ! $this->isValidStatus($response['status'])) {
            return [];
        }

        return $this->normalize($response['headers']);
    }

    /**
     * Capture the final response's headers without downloading the body.
     *
     * @return array{status: ?int, headers: array<string, string>, is_icy_status: bool}|null
     *                                                                                       null when the transport itself failed (connection error,
     *                                                                                       unsupported scheme, or the shared deadline expired).
     */
    public function probeHeaders(string $url): ?array
    {
        if (! $this->isSupportedUrl($url)) {
            $this->warn('StreamIcyProbe: refusing non-http(s) URL '.$this->sanitize($url));

            return null;
        }

        // One monotonic deadline shared across every transport attempt, so the
        // whole probe is bounded by `timeout` rather than timeout × attempts.
        $deadline = microtime(true) + $this->timeout;

        $curlResult = $this->probeWithCurl($url);
        if (is_array($curlResult)) {
            // Non-empty = captured metadata; empty = the server answered but not
            // with a valid stream response. Either way the cURL attempt is
            // definitive — do not re-request the same URL.
            return $curlResult;
        }

        if (microtime(true) >= $deadline) {
            return null;
        }

        return $this->probeWithStreamByte($url, $deadline);
    }

    /**
     * cURL probe with certificate verification always enabled.
     *
     * @return array{status: ?int, headers: array<string, string>, is_icy_status: bool}|null
     *                                                                                       the captured response when headers were read, an empty-headers
     *                                                                                       response when the server answered but not with a valid stream
     *                                                                                       (no fallback worth attempting), or null when the transport
     *                                                                                       itself failed (the caller may try the stream fallback).
     */
    private function probeWithCurl(string $url): ?array
    {
        $raw = [];
        $finalStatus = null;
        $isIcyStatus = false;

        $ch = curl_init($url);

        if ($ch === false) {
            $this->warn('StreamIcyProbe: curl_init failed for '.$this->sanitize($url));

            return null;
        }

        try {
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => false,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => $this->maxRedirects,
                CURLOPT_CONNECTTIMEOUT => $this->connectTimeout,
                CURLOPT_TIMEOUT => $this->timeout,
                CURLOPT_NOSIGNAL => true,
                CURLOPT_HTTPHEADER => ['Icy-MetaData: 1', 'User-Agent: VLC/3.0.18'],
                CURLOPT_BUFFERSIZE => 1024,
                // Fail closed on TLS — never retry with verification disabled.
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_HEADERFUNCTION => function ($ch, string $line) use (&$raw, &$finalStatus, &$isIcyStatus): int {
                    if (str_starts_with($line, 'HTTP/')) {
                        // A redirect restarts the header chain; keep only the
                        // final response's headers and status.
                        $raw = [];
                        $finalStatus = $this->parseStatusLine($line);
                        $isIcyStatus = false;
                    } elseif (str_starts_with($line, 'ICY ')) {
                        // SHOUTcast answers "ICY 200 OK" instead of an HTTP line.
                        $raw = [];
                        $finalStatus = $this->parseStatusLine($line);
                        $isIcyStatus = true;
                    } elseif (str_contains($line, ':')) {
                        [$name, $value] = explode(':', $line, 2);
                        $raw[strtolower(trim($name))] = trim($value);
                    }

                    return strlen($line);
                },
                CURLOPT_WRITEFUNCTION => function (): int {
                    // Abort the body transfer immediately — headers are all we need.
                    return 0;
                },
            ]);

            $cafile = ini_get('openssl.cafile');
            if ($cafile) {
                curl_setopt($ch, CURLOPT_CAINFO, $cafile);
            }

            $capath = ini_get('openssl.capath');
            if ($capath) {
                curl_setopt($ch, CURLOPT_CAPATH, $capath);
            }

            $ok = curl_exec($ch);
            $errno = curl_errno($ch);
            $error = curl_error($ch);

            $captured = $finalStatus !== null;

            if ($captured) {
                // Headers were read — the answer is definitive whether or not
                // the status was a valid stream response.
                return [
                    'status' => $finalStatus,
                    'headers' => $raw,
                    'is_icy_status' => $isIcyStatus,
                ];
            }

            // The no-op write callback aborts the body transfer, so a successful
            // header capture surfaces as CURLE_WRITE_ERROR (23) rather than a
            // truthy return. With headers captured above that is success; any
            // other error before the first response block is a transport problem.
            if ($errno === 28) {
                $this->warn('StreamIcyProbe: connection timed out (curl error 28) for '.$this->sanitize($url));

                return ['status' => null, 'headers' => [], 'is_icy_status' => false];
            }

            if ($this->isSslError($errno, $error)) {
                $this->warn('StreamIcyProbe: TLS verification failed for '.$this->sanitize($url).' (curl error '.$errno.').');

                // Fail closed — do not fall back to an unverified transport.
                return ['status' => null, 'headers' => [], 'is_icy_status' => false];
            }

            if ($errno > 0) {
                $this->warn('StreamIcyProbe: curl error '.$errno.' ('.$error.') for '.$this->sanitize($url));
            }

            return null;
        } finally {
            // curl_close() is a no-op since PHP 8.0 and deprecated since 8.5;
            // the handle is released when $ch goes out of scope.
        }
    }

    /**
     * Fallback probe using a 1-byte stream read so infinite streams return
     * headers instantly. TLS is verified exactly like the cURL transport and
     * metadata is accepted only from a valid final response block.
     *
     * @return array{status: ?int, headers: array<string, string>, is_icy_status: bool}|null
     */
    private function probeWithStreamByte(string $url, float $deadline): ?array
    {
        $remaining = $deadline - microtime(true);
        if ($remaining <= 0) {
            return null;
        }

        $ssl = ['verify_peer' => true, 'verify_peer_name' => true];
        $cafile = ini_get('openssl.cafile');
        if ($cafile) {
            $ssl['cafile'] = $cafile;
        }

        $capath = ini_get('openssl.capath');
        if ($capath) {
            $ssl['capath'] = $capath;
        }

        $ctx = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => "User-Agent: VLC/3.0.18\r\nIcy-MetaData: 1\r\nAccept: */*\r\n",
                'timeout' => $remaining,
                'follow_location' => 1,
                'max_redirects' => $this->maxRedirects,
                // Keep the response headers even for 4xx/5xx so the status line
                // can be validated instead of treating errors as metadata.
                'ignore_errors' => true,
            ],
            'ssl' => $ssl,
        ]);

        // The http wrapper only sets $http_response_header once headers arrive.
        // When the connection fails before any response the variable is left
        // undefined, so initialize it to distinguish "no response" from "empty".
        $http_response_header = [];

        @file_get_contents($url, false, $ctx, 0, 1);

        if ($http_response_header === []) {
            return null;
        }

        $finalStatus = $this->parseStatusLine($http_response_header[0]);
        $isIcyStatus = (bool) preg_match('/^ICY[^\d]*\d{3}/', $http_response_header[0]);

        $raw = [];
        foreach (array_slice($http_response_header, 1) as $line) {
            if (str_contains($line, ':')) {
                [$name, $value] = explode(':', $line, 2);
                $raw[strtolower(trim($name))] = trim($value);
            }
        }

        return [
            'status' => $finalStatus,
            'headers' => $raw,
            'is_icy_status' => $isIcyStatus,
        ];
    }

    private function isSupportedUrl(string $url): bool
    {
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true);
    }

    private function isSslError(int $errno, string $error): bool
    {
        return in_array($errno, [35, 51, 53, 58, 59, 60, 77, 80, 83, 90, 91], true)
            || str_contains(strtolower($error), 'ssl')
            || str_contains(strtolower($error), 'certificate');
    }

    /**
     * Extract the status code from an HTTP or SHOUTcast ("ICY 200 OK") status line.
     */
    private function parseStatusLine(string $line): ?int
    {
        if (preg_match('/^ICY[^\d]*(\d{3})/', $line, $matches)) {
            return (int) $matches[1];
        }

        if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $line, $matches)) {
            return (int) $matches[1];
        }

        return null;
    }

    private function isValidStatus(?int $status): bool
    {
        return in_array($status, [200, 206], true);
    }

    /**
     * Log-safe form of a stream URL — scheme, host, port and path only. Stream
     * URLs may embed credentials or signed query parameters that must never
     * leak into logs.
     */
    private function sanitize(string $url): string
    {
        $parts = parse_url($url);
        if ($parts === false) {
            return '(invalid url)';
        }

        $scheme = $parts['scheme'] ?? '';
        $host = $parts['host'] ?? '';
        $port = $parts['port'] ?? '';
        $path = $parts['path'] ?? '';

        return $scheme.'://'.$host.($port !== '' ? ':'.$port : '').$path;
    }

    /**
     * Emit a warning through the Laravel logger when a container-backed logger
     * is available. The probe is exercised by raw PHPUnit unit tests that boot
     * no application container, so the facade must not be resolved blindly.
     */
    private function warn(string $message): void
    {
        // The probe is exercised by raw PHPUnit unit tests that boot no
        // application container (and by parallelized suites where a shared
        // container may lack the log binding) — never resolve the facade blind.
        $container = Container::getInstance();
        if (! $container->bound('log')) {
            return;
        }

        Log::warning($message);
    }

    /**
     * Map an upstream Content-Type to our canonical codec label.
     */
    public static function codecFromContentType(string $contentType): ?string
    {
        $mime = strtolower(trim(explode(';', $contentType, 2)[0]));

        return match (true) {
            in_array($mime, ['audio/mpeg', 'audio/mp3', 'audio/mpeg3', 'audio/x-mpeg-3'], true) => 'mp3',
            in_array($mime, ['audio/aac', 'audio/aacp', 'audio/x-aac', 'audio/mp4'], true) => 'aac',
            in_array($mime, ['audio/ogg', 'application/ogg', 'audio/vorbis'], true) => 'ogg',
            in_array($mime, ['audio/opus'], true) => 'opus',
            in_array($mime, ['audio/flac', 'audio/x-flac'], true) => 'flac',
            default => null,
        };
    }

    /**
     * Normalize raw header map into the probe result shape.
     *
     * @param  array<string, string>  $raw
     * @return array{name?: string, genre?: string, description?: string, url?: string, codec?: string, bitrate?: int}
     */
    protected function normalize(array $raw): array
    {
        $result = [];

        if (! empty($raw['icy-name'])) {
            $result['name'] = $raw['icy-name'];
        }

        if (! empty($raw['icy-genre'])) {
            $result['genre'] = $raw['icy-genre'];
        }

        if (! empty($raw['icy-description'])) {
            $result['description'] = $raw['icy-description'];
        }

        if (! empty($raw['icy-url']) && Str::startsWith($raw['icy-url'], ['http://', 'https://'])) {
            $result['url'] = $raw['icy-url'];
        }

        $contentType = $raw['content-type'] ?? '';
        $result['content_type'] = $contentType !== '' ? $contentType : null;
        $codec = self::codecFromContentType($contentType);
        if ($codec !== null) {
            $result['codec'] = $codec;
        }

        $audioInfo = $raw['icy-audio-info'] ?? '';
        if (preg_match('/bitrate=(\d+)/', $audioInfo, $matches)) {
            $result['bitrate'] = (int) $matches[1];
        }

        if (! isset($result['bitrate']) && ! empty($raw['icy-br'])) {
            $result['bitrate'] = (int) $raw['icy-br'];
        }

        return $result;
    }
}
