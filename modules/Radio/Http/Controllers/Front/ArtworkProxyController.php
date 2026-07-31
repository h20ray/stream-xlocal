<?php

namespace Modules\Radio\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Radio\Services\Artwork\ArtworkStorageService;
use Modules\Radio\Services\UrlSafetyGuard;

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
    public function __construct(
        private readonly ArtworkStorageService $storage,
        private readonly UrlSafetyGuard $urlSafety,
    ) {}

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'url' => ['required', 'string', 'url', 'max:2048'],
        ]);

        $remoteUrl = $validated['url'];

        // Block obviously non-image URLs and internal network requests
        if (! $this->urlSafety->isAllowed($remoteUrl)) {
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
}
