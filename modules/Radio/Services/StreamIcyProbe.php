<?php

declare(strict_types=1);

namespace Modules\Radio\Services;

use Illuminate\Container\Container;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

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
 */
class StreamIcyProbe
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
        $raw = [];
        $cacert = ini_get('openssl.cafile');

        $ch = curl_init($url);

        if ($ch === false) {
            $this->warn("StreamIcyProbe: curl_init failed for {$url}");

            return [];
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => $this->maxRedirects,
            CURLOPT_CONNECTTIMEOUT => $this->connectTimeout,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_NOSIGNAL => true,
            CURLOPT_HTTPHEADER => ['Icy-MetaData: 1', 'User-Agent: VLC/3.0.18'],
            CURLOPT_BUFFERSIZE => 1024,
            CURLOPT_HEADERFUNCTION => function ($ch, string $line) use (&$raw): int {
                if (str_starts_with($line, 'HTTP/')) {
                    // A redirect restarts the header chain; keep only the final
                    // response's headers.
                    $raw = [];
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

        if ($cacert) {
            curl_setopt($ch, CURLOPT_CAINFO, $cacert);
        }

        $ok = curl_exec($ch);

        if ($ok === false) {
            $errno = curl_errno($ch);
            $error = curl_error($ch);
            $this->warn("StreamIcyProbe: curl error {$errno} ({$error}) for {$url}");

            return [];
        }

        return $this->normalize($raw);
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
        if (Str::contains($contentType, 'aac')) {
            $result['codec'] = 'aac';
        } elseif (Str::contains($contentType, 'ogg')) {
            $result['codec'] = 'ogg';
        } elseif (Str::contains($contentType, 'mpeg') || Str::contains($contentType, 'mp3')) {
            $result['codec'] = 'mp3';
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
