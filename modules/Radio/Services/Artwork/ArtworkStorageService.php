<?php

namespace Modules\Radio\Services\Artwork;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Modules\Radio\Services\UrlSafetyGuard;

/**
 * Downloads remote artwork images and stores them on the local public disk.
 *
 * Why this exists:
 *   - iTunes CDN URLs are cross-origin → canvas taint → color extraction fails.
 *   - External CDN URLs can expire or rotate.
 *   - Serving from our own domain is faster for users on the same CDN/region.
 *
 * Storage layout:
 *   storage/app/public/artwork/{md5(normalized_url)}.{ext}
 *   → publicly accessible at /storage/artwork/{hash}.{ext}
 *
 * Deduplication:
 *   The file hash is derived from the normalized URL (scheme+host+path,
 *   no query string). If the file already exists on disk the download is
 *   skipped and the cached local URL is returned immediately.
 */
class ArtworkStorageService
{
    private const DISK = 'public';

    private const DIRECTORY = 'artwork';

    private const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    private const DEFAULT_EXTENSION = 'jpg';

    private const DOWNLOAD_TIMEOUT = 10;

    /** Maximum file size accepted (bytes). 2 MB is more than enough for album art. */
    private const MAX_BYTES = 2 * 1024 * 1024;

    /**
     * Download the image at $remoteUrl and return the local public URL.
     *
     * Returns a root-relative path (/storage/artwork/...) rather than an
     * absolute URL so the path is always same-origin regardless of whether
     * the app is accessed via `localhost`, `127.0.0.1`, or a real domain.
     * This prevents CORS/canvas-taint errors in the colour extractor.
     *
     * Returns null if the download fails or the content is not an image.
     * Never throws — callers should treat null as "use the original URL".
     */
    public function store(string $remoteUrl): ?string
    {
        try {
            $normalized = $this->normalizeUrl($remoteUrl);
            $hash = md5($normalized);
            $extension = $this->extensionFromUrl($normalized);
            $storagePath = self::DIRECTORY.'/'.$hash.'.'.$extension;

            // Already cached — return the existing relative path.
            if (Storage::disk(self::DISK)->exists($storagePath)) {
                return $this->relativePath($storagePath);
            }

            $body = $this->downloadAndValidate($remoteUrl);

            if ($body === null) {
                Log::warning('[ArtworkStorageService] Download failed', [
                    'url' => $remoteUrl,
                ]);

                return null;
            }

            Storage::disk(self::DISK)->put($storagePath, $body);

            return $this->relativePath($storagePath);
        } catch (\Throwable $e) {
            Log::error('[ArtworkStorageService] Unexpected error', [
                'url' => $remoteUrl,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Download multiple remote artwork images concurrently and return their local public URLs.
     *
     * @param  array<string|int, string>  $remoteUrls
     * @return array<string|int, string|null> Keyed by original array keys.
     */
    public function storeMany(array $remoteUrls): array
    {
        $results = [];
        $misses = [];

        $urlSafety = app(UrlSafetyGuard::class);

        foreach ($remoteUrls as $key => $remoteUrl) {
            if (empty($remoteUrl) || ! $urlSafety->isAllowed($remoteUrl)) {
                $results[$key] = null;

                continue;
            }

            $local = $this->localUrl($remoteUrl);
            if ($local !== null) {
                $results[$key] = $local;
            } else {
                $misses[$key] = $remoteUrl;
            }
        }

        if (empty($misses)) {
            return $results;
        }

        $responses = Http::pool(function ($pool) use ($misses) {
            return collect($misses)->map(function (string $remoteUrl, string|int $key) use ($pool) {
                return $pool->as((string) $key)
                    ->timeout(self::DOWNLOAD_TIMEOUT)
                    ->withHeaders(['Accept' => 'image/*'])
                    ->withOptions(['allow_redirects' => false])
                    ->get($remoteUrl);
            })->all();
        });

        foreach ($misses as $key => $remoteUrl) {
            $response = $responses[(string) $key] ?? null;

            if ($response instanceof Response && $response->successful()) {
                $body = $this->validateResponse($response);

                if ($body !== null) {
                    $normalized = $this->normalizeUrl($remoteUrl);
                    $hash = md5($normalized);
                    $extension = $this->extensionFromUrl($normalized);
                    $storagePath = self::DIRECTORY.'/'.$hash.'.'.$extension;

                    Storage::disk(self::DISK)->put($storagePath, $body);
                    $results[$key] = $this->relativePath($storagePath);

                    continue;
                }

                // Invalid content: purge any file already stored at this path so
                // a later localUrl() check never resurrects the bad body.
                $this->delete($remoteUrl);
            }

            $results[$key] = null;
        }

        return $results;
    }

    /**
     * Delete the locally stored file for the given remote URL, if it exists.
     * Used when artwork needs to be refreshed.
     */
    public function delete(string $remoteUrl): void
    {
        try {
            $normalized = $this->normalizeUrl($remoteUrl);
            $hash = md5($normalized);
            $extension = $this->extensionFromUrl($normalized);
            $storagePath = self::DIRECTORY.'/'.$hash.'.'.$extension;

            if (Storage::disk(self::DISK)->exists($storagePath)) {
                Storage::disk(self::DISK)->delete($storagePath);
            }
        } catch (\Throwable) {
            // Deletion failure is non-critical.
        }
    }

    /**
     * Return the relative path for a remote URL if the file is already
     * stored, without triggering a download.
     */
    public function localUrl(string $remoteUrl): ?string
    {
        try {
            $normalized = $this->normalizeUrl($remoteUrl);
            $hash = md5($normalized);
            $extension = $this->extensionFromUrl($normalized);
            $storagePath = self::DIRECTORY.'/'.$hash.'.'.$extension;

            if (Storage::disk(self::DISK)->exists($storagePath)) {
                return $this->relativePath($storagePath);
            }
        } catch (\Throwable) {
            // fall through
        }

        return null;
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    /**
     * Download a single image with the shared timeout/headers and validate the
     * content is an image within the size limit.
     *
     * Returns the raw body on success, null otherwise. Never throws.
     */
    private function downloadAndValidate(string $remoteUrl): ?string
    {
        try {
            $response = Http::timeout(self::DOWNLOAD_TIMEOUT)
                ->withHeaders(['Accept' => 'image/*'])
                ->withOptions(['allow_redirects' => false])
                ->get($remoteUrl);

            return $this->validateResponse($response);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Validate a downloaded response: 2xx, image content type, size within limit.
     */
    private function validateResponse(Response $response): ?string
    {
        if (! $response->successful()) {
            return null;
        }

        $contentType = strtolower(trim(explode(';', (string) $response->header('Content-Type', ''), 2)[0]));
        if ($contentType !== '' && ! str_starts_with($contentType, 'image/')) {
            return null;
        }

        $body = $response->body();
        if ($body === '' || strlen($body) > self::MAX_BYTES) {
            return null;
        }

        if ($contentType === '' || $contentType === 'image/svg+xml') {
            if (@getimagesizefromstring($body) === false) {
                return null;
            }
        }

        return $body;
    }

    /**
     * Build a root-relative path that is always same-origin.
     *
     * Storage::disk('public')->url() bakes APP_URL into the result, so
     * accessing the app via 127.0.0.1 while APP_URL=localhost produces a
     * cross-origin URL that the canvas API blocks. A relative path avoids
     * this entirely — the browser resolves it against the current origin.
     *
     * The public disk symlink maps:
     *   storage/app/public/{path}  →  public/storage/{path}  →  /storage/{path}
     */
    private function relativePath(string $storagePath): string
    {
        return '/storage/'.$storagePath;
    }

    /**
     * Strip query string and fragment — only scheme+host+path matter for
     * deduplication since iTunes CDN URLs use only the path to identify images.
     */
    private function normalizeUrl(string $url): string
    {
        try {
            $parts = parse_url($url);

            $scheme = isset($parts['scheme']) ? $parts['scheme'].'://' : '';
            $host = $parts['host'] ?? '';
            $port = isset($parts['port']) ? ':'.$parts['port'] : '';
            $path = $parts['path'] ?? '';

            return $scheme.$host.$port.$path ?: $url;
        } catch (\Throwable) {
            return $url;
        }
    }

    private function extensionFromUrl(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH) ?? '';
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        // Strip any non-alphanumeric chars a CDN might append to the extension
        $ext = preg_replace('/[^a-z0-9]/', '', $ext) ?? '';

        return in_array($ext, self::ALLOWED_EXTENSIONS, true)
            ? $ext
            : self::DEFAULT_EXTENSION;
    }
}
