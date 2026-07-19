<?php

namespace Modules\Radio\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Radio\Services\Artwork\ArtworkStorageService;

/**
 * On-demand artwork proxy for the frontend.
 *
 * The frontend calls this when it receives an external artwork URL
 * (e.g. from AzuraCast's song.art field via SSE) and needs to serve it
 * from the same origin to allow canvas-based color extraction.
 *
 * POST /radio/artwork/proxy
 *   body: { url: string }
 *   returns: { local_url: string } | { error: string }
 *
 * Rate limiting is applied at the route level (10 req/min per IP).
 * The storage layer deduplicates by URL hash, so repeated calls for
 * the same image are instant (file-exists check only).
 */
class ArtworkProxyController extends Controller
{
    public function __construct(private readonly ArtworkStorageService $storage) {}

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'url' => ['required', 'string', 'url', 'max:2048'],
        ]);

        $remoteUrl = $validated['url'];

        // Block obviously non-image URLs and internal network requests
        if (! $this->isAllowedUrl($remoteUrl)) {
            return response()->json(['error' => 'URL not allowed'], 422);
        }

        $localUrl = $this->storage->store($remoteUrl);

        if (! $localUrl) {
            // Return the original URL so the frontend still has something to show.
            return response()->json([
                'local_url' => $remoteUrl,
                'proxied' => false,
            ]);
        }

        return response()->json([
            'local_url' => $localUrl,
            'proxied' => true,
        ]);
    }

    /**
     * Basic SSRF guard — reject localhost, private IP ranges, and non-http(s).
     */
    private function isAllowedUrl(string $url): bool
    {
        $parsed = parse_url($url);

        if (! isset($parsed['scheme']) || ! in_array($parsed['scheme'], ['http', 'https'], true)) {
            return false;
        }

        $host = strtolower($parsed['host'] ?? '');

        if (empty($host)) {
            return false;
        }

        // Block localhost variants
        if (in_array($host, ['localhost', '127.0.0.1', '::1', '0.0.0.0'], true)) {
            return false;
        }

        // Block private IPv4 ranges (RFC 1918)
        if (preg_match('/^(10\.|172\.(1[6-9]|2\d|3[01])\.|192\.168\.)/', $host)) {
            return false;
        }

        // Block link-local
        if (str_starts_with($host, '169.254.')) {
            return false;
        }

        return true;
    }
}
