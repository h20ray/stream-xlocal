<?php

namespace Modules\Radio\Services\Artwork;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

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

            $response = Http::timeout(self::DOWNLOAD_TIMEOUT)
                ->withHeaders(['Accept' => 'image/*'])
                ->get($remoteUrl);

            if (! $response->successful()) {
                Log::warning('[ArtworkStorageService] Download failed', [
                    'url' => $remoteUrl,
                    'status' => $response->status(),
                ]);

                return null;
            }

            // Validate content type
            $contentType = $response->header('Content-Type', '');
            if ($contentType && ! str_starts_with($contentType, 'image/')) {
                Log::warning('[ArtworkStorageService] Non-image content type', [
                    'url' => $remoteUrl,
                    'content_type' => $contentType,
                ]);

                return null;
            }

            // Guard against suspiciously large files
            $body = $response->body();
            if (strlen($body) > self::MAX_BYTES) {
                Log::warning('[ArtworkStorageService] File too large', [
                    'url' => $remoteUrl,
                    'bytes' => strlen($body),
                ]);

                return null;
            }

            Storage::disk(self::DISK)->put($storagePath, $body);

            $relativePath = $this->relativePath($storagePath);

            Log::debug('[ArtworkStorageService] Stored artwork', [
                'remote' => $remoteUrl,
                'local' => $relativePath,
            ]);

            return $relativePath;
        } catch (\Throwable $e) {
            Log::error('[ArtworkStorageService] Unexpected error', [
                'url' => $remoteUrl,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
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
