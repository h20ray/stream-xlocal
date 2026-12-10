<?php

namespace Modules\Radio\Services\Stream;

use Illuminate\Support\Facades\Http;
use Modules\Radio\Services\UrlSafetyGuard;

/**
 * Shared stream-reachability check used by every provider's fetchHealth().
 *
 * Uses a 1-byte ranged GET over the standard Http client (so tests can fake
 * it) instead of an unbounded GET that would buffer an infinite audio stream,
 * and validates that the answer is actually an audio/video stream rather than
 * a 200 HTML error page.
 */
class StreamHealthCheck
{
    private const AUDIO_MIME_PREFIXES = ['audio/', 'video/', 'application/ogg'];

    private const AUDIO_MIME_EXACT = [
        'application/vnd.apple.mpegurl',
        'application/x-mpegurl',
        'application/octet-stream',
    ];

    /**
     * Check whether a stream URL answers with a live stream response.
     *
     * @return array{up: bool, status: ?int, content_type: ?string, message: ?string}
     */
    public function check(string $url): array
    {
        if (! app(UrlSafetyGuard::class)->isAllowed($url)) {
            return ['up' => false, 'status' => null, 'content_type' => null, 'message' => 'URL not allowed'];
        }

        try {
            $response = Http::withHeaders([
                'Icy-MetaData' => '1',
                'User-Agent' => 'VLC/3.0.18',
                'Range' => 'bytes=0-0',
            ])
                // Servers that ignore Range and answer a live stream would pin
                // a buffered GET forever — read headers only, never the body.
                ->withOptions(['stream' => true])
                ->timeout(4)
                ->connectTimeout(2)
                ->get($url);
        } catch (\Throwable $e) {
            return ['up' => false, 'status' => null, 'content_type' => null, 'message' => $e->getMessage()];
        }

        $status = $response->status();
        $contentType = strtolower(trim(explode(';', (string) $response->header('Content-Type'), 2)[0]));

        if ($status < 200 || $status >= 300) {
            return ['up' => false, 'status' => $status, 'content_type' => $contentType, 'message' => 'non-2xx response'];
        }

        if (! $this->isStreamContentType($contentType)) {
            return [
                'up' => false,
                'status' => $status,
                'content_type' => $contentType,
                'message' => 'server answered with non-stream content ('.($contentType ?: 'no content type').')',
            ];
        }

        return ['up' => true, 'status' => $status, 'content_type' => $contentType, 'message' => null];
    }

    private function isStreamContentType(string $contentType): bool
    {
        if ($contentType === '') {
            // Header-less answers are rare but do happen on legacy servers that
            // still stream valid audio — accept them rather than failing an
            // otherwise healthy stream.
            return true;
        }

        foreach (self::AUDIO_MIME_PREFIXES as $prefix) {
            if (str_starts_with($contentType, $prefix)) {
                return true;
            }
        }

        return in_array($contentType, self::AUDIO_MIME_EXACT, true);
    }
}
