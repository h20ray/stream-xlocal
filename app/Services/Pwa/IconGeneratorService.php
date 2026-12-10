<?php

namespace App\Services\Pwa;

use App\Models\Setting;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Services\UrlSafetyGuard;

class IconGeneratorService
{
    public function __construct(
        private readonly UrlSafetyGuard $urlSafety,
    ) {}

    /**
     * Serve a dynamically generated PNG icon with transparent or maskable background.
     */
    public function generateIcon(int $size, string $purpose): Response
    {
        if ($size < 16 || $size > 1024) {
            $size = 512;
        }

        $pwaIcon = Setting::get('pwa_icon') ?: Setting::get('site_icon');
        $bgHex = Setting::get('pwa_background_color', '#0f172a');
        $cacheKey = 'pwa:icon:'.md5("{$size}:{$purpose}:{$pwaIcon}:{$bgHex}");

        /** @var array{body: string, content_type: string} $cached */
        $cached = Cache::remember($cacheKey, 86400, function () use ($size, $purpose, $pwaIcon, $bgHex): array {
            $isLocalFile = false;

            if (! $pwaIcon && file_exists(public_path('apple-touch-icon.png'))) {
                $pwaIcon = public_path('apple-touch-icon.png');
                $isLocalFile = true;
            }

            if ($pwaIcon && function_exists('imagecreatetruecolor')) {
                $fileContents = $this->readLocalIconBytes($pwaIcon, $isLocalFile);

                if ($fileContents) {
                    $png = $this->renderResizedPng($fileContents, $size, $purpose, $bgHex);

                    if ($png !== null) {
                        return ['body' => $png, 'content_type' => 'image/png'];
                    }
                }
            }

            $svg = file_get_contents(public_path('favicon.svg'));

            return ['body' => $svg === false ? '' : $svg, 'content_type' => 'image/svg+xml'];
        });

        return response($cached['body'])
            ->header('Content-Type', $cached['content_type'])
            ->header('Cache-Control', 'public, max-age=86400');
    }

    /**
     * Render a station-specific resized icon using GD.
     */
    public function generateStationIconResponse(RadioStation $station, int $size, string $purpose): Response
    {
        if ($station->status !== 'published' || $station->visibility !== 'public') {
            abort(404);
        }

        if ($size < 16 || $size > 1024) {
            $size = 512;
        }

        $settings = $station->settings_json ?? [];
        $iconPath = $settings['pwa_icon_url'] ?? $station->logo_url ?? null;
        $bgHex = $settings['pwa_background_color'] ?? $station->secondary_color ?? '#0f172a';

        if (! $iconPath || ! function_exists('imagecreatetruecolor')) {
            return $this->generateIcon($size, $purpose);
        }

        $cacheKey = 'pwa:station-icon:'.md5("{$station->id}:{$size}:{$purpose}:{$iconPath}:{$bgHex}");

        /** @var string|null $png */
        $png = Cache::remember($cacheKey, 86400, function () use ($iconPath, $size, $purpose, $bgHex): ?string {
            $fileContents = $this->readLocalIconBytes($iconPath, false);

            if (! $fileContents) {
                try {
                    $prodFileUrl = null;

                    if (str_starts_with($iconPath, 'http://') || str_starts_with($iconPath, 'https://')) {
                        $prodFileUrl = $iconPath;
                    } else {
                        $path = $this->extractPublicDiskPath($iconPath);
                        $prodUrl = config('filesystems.production_storage_url');
                        if (! empty($prodUrl) && $path !== null) {
                            $prodFileUrl = rtrim((string) $prodUrl, '/').'/storage/'.ltrim($path, '/');
                        }
                    }

                    if ($prodFileUrl !== null && $this->urlSafety->isAllowed($prodFileUrl)) {
                        $response = Http::timeout(4)->withoutRedirecting()->get($prodFileUrl);
                        if ($response->successful()) {
                            $fileContents = $response->body();
                        }
                    }
                } catch (\Throwable) {
                    // ignore
                }
            }

            if (! $fileContents) {
                return null;
            }

            return $this->renderResizedPng($fileContents, $size, $purpose, $bgHex);
        });

        if ($png !== null) {
            return response($png)
                ->header('Content-Type', 'image/png')
                ->header('Cache-Control', 'public, max-age=86400');
        }

        return $this->generateIcon($size, $purpose);
    }

    /**
     * Read icon bytes from a local file or the public storage disk safely.
     */
    private function readLocalIconBytes(string $iconPath, bool $isLocalFile): ?string
    {
        if ($isLocalFile) {
            $bytes = @file_get_contents($iconPath);

            return $bytes === false ? null : $bytes;
        }

        $path = $this->extractPublicDiskPath($iconPath);
        if ($path === null) {
            return null;
        }

        return Storage::disk('public')->exists($path) ? Storage::disk('public')->get($path) : null;
    }

    /**
     * Extract a safe relative path on the public disk, rejecting external URLs and traversal.
     */
    private function extractPublicDiskPath(string $iconPath): ?string
    {
        if (str_contains($iconPath, '..')) {
            return null;
        }

        if (preg_match('#/?storage/(.+)$#', $iconPath, $matches)) {
            $candidate = ltrim($matches[1], '/');

            return str_contains($candidate, '..') ? null : $candidate;
        }

        if (str_starts_with($iconPath, 'http://') || str_starts_with($iconPath, 'https://')) {
            return null;
        }

        $candidate = ltrim(str_replace(Storage::url(''), '', $iconPath), '/');

        return ($candidate === '' || str_contains($candidate, '..')) ? null : $candidate;
    }

    /**
     * Resize raw image bytes into a square PNG (transparent or maskable).
     *
     * @param  int<1, max>  $size
     */
    private function renderResizedPng(string $fileContents, int $size, string $purpose, string $bgHex): ?string
    {
        $source = @imagecreatefromstring($fileContents);

        if ($source === false) {
            return null;
        }

        $im = @imagecreatetruecolor($size, $size);

        if ($im === false) {
            imagedestroy($source);

            return null;
        }

        try {
            imagealphablending($im, false);
            imagesavealpha($im, true);

            if ($purpose === 'maskable') {
                $r = min(255, max(0, (int) hexdec(substr($bgHex, 1, 2))));
                $g = min(255, max(0, (int) hexdec(substr($bgHex, 3, 2))));
                $b = min(255, max(0, (int) hexdec(substr($bgHex, 5, 2))));
                $bgColor = (int) imagecolorallocate($im, $r, $g, $b);
                imagefill($im, 0, 0, $bgColor);
            } else {
                $transparent = (int) imagecolorallocatealpha($im, 0, 0, 0, 127);
                imagefill($im, 0, 0, $transparent);
            }

            imagealphablending($im, true);

            if ($purpose === 'maskable') {
                $destSize = (int) ($size * 0.6);
                $offset = (int) (($size - $destSize) / 2);
                imagecopyresampled(
                    $im, $source,
                    $offset, $offset, 0, 0,
                    $destSize, $destSize,
                    imagesx($source), imagesy($source)
                );
            } else {
                imagecopyresampled(
                    $im, $source,
                    0, 0, 0, 0,
                    $size, $size,
                    imagesx($source), imagesy($source)
                );
            }

            ob_start();
            imagepng($im);
            $data = ob_get_clean();

            return is_string($data) && $data !== '' ? $data : null;
        } finally {
            imagedestroy($im);
            imagedestroy($source);
        }
    }
}
