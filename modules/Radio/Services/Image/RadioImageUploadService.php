<?php

namespace Modules\Radio\Services\Image;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class RadioImageUploadService
{
    private const DISK = 'public';

    /**
     * Map image upload types to subdirectories and max dimensions [width, height].
     *
     * @var array<string, array{dir: string, max_width: int, max_height: int}>
     */
    private const TYPE_CONFIG = [
        'logo' => ['dir' => 'radio/logos', 'max_width' => 600, 'max_height' => 600],
        'banner' => ['dir' => 'radio/banners', 'max_width' => 2660, 'max_height' => 1496],
        'cover' => ['dir' => 'radio/covers', 'max_width' => 1200, 'max_height' => 1200],
        'pwa_icon' => ['dir' => 'radio/pwa_icons', 'max_width' => 512, 'max_height' => 512],
    ];

    /**
     * Fallback directory + dimensions for an unknown upload type.
     *
     * @var array{dir: string, max_width: int, max_height: int}
     */
    private const DEFAULT_CONFIG = ['dir' => 'radio/misc', 'max_width' => 1000, 'max_height' => 1000];

    /**
     * Upload an image file, convert it to WebP format, delete any existing file at $oldUrl, and return public URL.
     */
    public function uploadStationImage(UploadedFile $file, string $type, ?string $oldUrl = null, int $quality = 85): string
    {
        if ($oldUrl) {
            $this->deleteImage($oldUrl);
        }

        $config = self::TYPE_CONFIG[$type] ?? self::DEFAULT_CONFIG;
        $directory = $config['dir'];

        $webpContent = $this->convertToWebp($file, $config['max_width'], $config['max_height'], $quality);

        $filename = md5(uniqid((string) microtime(true), true)).'.webp';
        $storagePath = "{$directory}/{$filename}";

        Storage::disk(self::DISK)->put($storagePath, $webpContent);

        return Storage::url($storagePath);
    }

    /**
     * Delete an image from public storage given its URL or relative path.
     */
    public function deleteImage(?string $url): void
    {
        if (! $url) {
            return;
        }

        $storageBase = Storage::url('');
        $path = null;

        if ($storageBase && str_starts_with($url, $storageBase)) {
            $path = substr($url, strlen($storageBase));
        } else {
            if (preg_match('#/storage/(.+)$#', $url, $matches)) {
                $path = $matches[1];
            }
        }

        if ($path && Storage::disk(self::DISK)->exists($path)) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    /**
     * Convert an uploaded image file into binary WebP data with optional resizing and alpha preservation.
     */
    protected function convertToWebp(UploadedFile $file, int $maxWidth, int $maxHeight, int $quality = 85): string
    {
        $realPath = $file->getRealPath();
        if (! $realPath || ! file_exists($realPath)) {
            return (string) file_get_contents($file->getPathname());
        }

        $fileContent = (string) file_get_contents($realPath);

        if (function_exists('imagecreatefromstring') && function_exists('imagewebp')) {
            try {
                $sourceImage = @imagecreatefromstring($fileContent);
                if ($sourceImage !== false) {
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

                    if ($targetImage !== false) {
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

                        ob_start();
                        $webpWritten = imagewebp($targetImage, null, $quality);
                        $webpData = ob_get_clean();

                        imagedestroy($sourceImage);
                        imagedestroy($targetImage);

                        if ($webpWritten && strlen($webpData) > 0) {
                            return $webpData;
                        }
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('[RadioImageUploadService] WebP conversion fallback', ['error' => $e->getMessage()]);
            }
        }

        return $fileContent;
    }
}
