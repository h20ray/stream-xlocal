<?php

namespace Modules\Profile\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Stores profile avatar/banner images as resized WebP on the public disk.
 *
 * @author Andoru
 */
class XLocalAvatarStorageService
{
    private const DISK = 'public';

    /**
     * Store a new avatar, returning its storage path. The caller is
     * responsible for deleting the replaced file after the row is saved.
     */
    public function storeAvatar(UploadedFile $file): string
    {
        return $this->store($file, 'avatar');
    }

    /**
     * Store a new banner, returning its storage path. The caller is
     * responsible for deleting the replaced file after the row is saved.
     */
    public function storeBanner(UploadedFile $file): string
    {
        return $this->store($file, 'banner');
    }

    /**
     * Delete an image from public storage given its relative path.
     */
    public function deleteImage(?string $path): void
    {
        if ($path && Storage::disk(self::DISK)->exists($path)) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    protected function store(UploadedFile $file, string $type): string
    {
        $config = config("xlocal_profile.{$type}", []);
        $directory = (string) ($config['directory'] ?? "profiles/{$type}s");
        $maxWidth = (int) ($config['max_width'] ?? 512);
        $maxHeight = (int) ($config['max_height'] ?? 512);
        $quality = (int) ($config['quality'] ?? 85);

        $converted = $this->convertToWebp($file, $maxWidth, $maxHeight, $quality);
        $filename = md5(uniqid((string) microtime(true), true)).'.'.$converted['extension'];
        $storagePath = "{$directory}/{$filename}";

        // `put()` runs inside the caller's DB transaction, but the write is not
        // rolled back if it throws mid-write or the transaction aborts. Clean up
        // the partial file here so a failed upload never leaves an orphan on the
        // public disk (the caller only learns the path after we return).
        try {
            Storage::disk(self::DISK)->put($storagePath, $converted['content']);
        } catch (\Throwable $e) {
            Storage::disk(self::DISK)->delete($storagePath);

            throw $e;
        }

        return $storagePath;
    }

    /**
     * Convert an uploaded image into resized WebP data, falling back to the raw
     * file bytes (preserving the original extension) when GD is unavailable or conversion fails.
     *
     * @return array{content: string, extension: string}
     */
    protected function convertToWebp(UploadedFile $file, int $maxWidth, int $maxHeight, int $quality = 85): array
    {
        $fallbackExt = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'png');
        if (! in_array($fallbackExt, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
            $fallbackExt = 'png';
        }

        $realPath = $file->getRealPath();
        if (! $realPath || ! file_exists($realPath)) {
            return ['content' => (string) file_get_contents($file->getPathname()), 'extension' => $fallbackExt];
        }

        $fileContent = (string) file_get_contents($realPath);

        if (! function_exists('imagecreatefromstring') || ! function_exists('imagewebp')) {
            Log::warning('[XLocalAvatarStorageService] GD unavailable, storing raw image bytes');

            return ['content' => $fileContent, 'extension' => $fallbackExt];
        }

        $sourceImage = null;
        $targetImage = null;

        try {
            $sourceImage = @imagecreatefromstring($fileContent);
            if ($sourceImage === false) {
                return ['content' => $fileContent, 'extension' => $fallbackExt];
            }

            $width = imagesx($sourceImage);
            $height = imagesy($sourceImage);

            $targetWidth = $width;
            $targetHeight = $height;

            if ($width > $maxWidth || $height > $maxHeight) {
                $ratio = min($maxWidth / $width, $maxHeight / $height);
                $targetWidth = max(1, (int) round($width * $ratio));
                $targetHeight = max(1, (int) round($height * $ratio));
            }

            $targetImage = imagecreatetruecolor($targetWidth, $targetHeight);
            if ($targetImage === false) {
                return ['content' => $fileContent, 'extension' => $fallbackExt];
            }

            imagealphablending($targetImage, false);
            imagesavealpha($targetImage, true);
            $transparent = imagecolorallocatealpha($targetImage, 255, 255, 255, 127);
            if ($transparent !== false) {
                imagefilledrectangle($targetImage, 0, 0, $targetWidth, $targetHeight, $transparent);
            }

            imagecopyresampled(
                $targetImage,
                $sourceImage,
                0,
                0,
                0,
                0,
                $targetWidth,
                $targetHeight,
                $width,
                $height
            );

            // The buffer must always be closed even if imagewebp throws, so the
            // catch below never leaves an orphaned output buffer behind.
            ob_start();
            try {
                $webpWritten = imagewebp($targetImage, null, $quality);
            } catch (\Throwable) {
                $webpWritten = false;
            } finally {
                $webpData = ob_get_clean();
            }

            if ($webpWritten && strlen((string) $webpData) > 0) {
                return ['content' => (string) $webpData, 'extension' => 'webp'];
            }
        } catch (\Throwable $e) {
            Log::warning('[XLocalAvatarStorageService] WebP conversion failed, storing raw image bytes', ['error' => $e->getMessage()]);
        } finally {
            if ($sourceImage) {
                imagedestroy($sourceImage);
            }
            if ($targetImage) {
                imagedestroy($targetImage);
            }
        }

        return ['content' => $fileContent, 'extension' => $fallbackExt];
    }
}
