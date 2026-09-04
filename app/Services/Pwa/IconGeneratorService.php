<?php

namespace App\Services\Pwa;

use App\Models\Setting;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Modules\Radio\Models\RadioStation;

class IconGeneratorService
{
    /**
     * Serve a dynamically generated PNG icon with transparent or maskable background.
     */
    public function generateIcon(int $size, string $purpose): Response
    {
        if ($size < 16 || $size > 1024) {
            $size = 512;
        }

        $pwaIcon = Setting::get('pwa_icon') ?: Setting::get('site_icon');
        $isLocalFile = false;

        if (! $pwaIcon && file_exists(public_path('apple-touch-icon.png'))) {
            $pwaIcon = public_path('apple-touch-icon.png');
            $isLocalFile = true;
        }

        if ($pwaIcon && function_exists('imagecreatetruecolor')) {
            if ($isLocalFile || (! str_starts_with($pwaIcon, 'http') && ! str_starts_with($pwaIcon, '/'))) {
                $fileContents = @file_get_contents($pwaIcon);
            } else {
                $path = str_replace(Storage::url(''), '', $pwaIcon);
                $fileContents = Storage::disk('public')->exists($path) ? Storage::disk('public')->get($path) : null;
            }

            if ($fileContents) {
                $source = @imagecreatefromstring($fileContents);

                if ($source !== false) {
                    $im = @imagecreatetruecolor($size, $size);

                    if ($im !== false) {
                        imagealphablending($im, false);
                        imagesavealpha($im, true);

                        if ($purpose === 'maskable') {
                            $bgHex = Setting::get('pwa_background_color', '#0f172a');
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
                        imagedestroy($im);
                        imagedestroy($source);

                        return response($data)
                            ->header('Content-Type', 'image/png');
                    }
                    imagedestroy($source);
                }
            }
        }

        $svg = file_get_contents(public_path('favicon.svg'));

        return response($svg === false ? '' : $svg)
            ->header('Content-Type', 'image/svg+xml');
    }

    /**
     * Render a station-specific resized icon using GD.
     */
    public function generateStationIconResponse(RadioStation $station, int $size, string $purpose): Response
    {
        if ($size < 16 || $size > 1024) {
            $size = 512;
        }

        $settings = $station->settings_json ?? [];
        $iconPath = $settings['pwa_icon_url'] ?? $station->logo_url ?? null;

        if ($iconPath && function_exists('imagecreatetruecolor')) {
            $path = str_replace(Storage::url(''), '', $iconPath);
            if (preg_match('#/?storage/(.+)$#', $iconPath, $matches)) {
                $path = $matches[1];
            }
            $fileContents = Storage::disk('public')->exists($path) ? Storage::disk('public')->get($path) : null;

            if (! $fileContents) {
                try {
                    $prodFileUrl = null;

                    if (str_starts_with($iconPath, 'http://') || str_starts_with($iconPath, 'https://')) {
                        $prodFileUrl = $iconPath;
                    } else {
                        $prodUrl = config('filesystems.production_storage_url');
                        if (! empty($prodUrl)) {
                            $prodFileUrl = rtrim((string) $prodUrl, '/').'/storage/'.ltrim($path, '/');
                        }
                    }

                    // Nothing to fetch (e.g. no production storage URL configured
                    // for a missing local icon) — leave the placeholder null.
                    if ($prodFileUrl !== null) {
                        $response = Http::timeout(4)->get($prodFileUrl);
                        if ($response->successful()) {
                            $fileContents = $response->body();
                        }
                    }
                } catch (\Throwable) {
                    // ignore
                }
            }

            if ($fileContents) {
                $source = @imagecreatefromstring($fileContents);

                if ($source !== false) {
                    $im = @imagecreatetruecolor($size, $size);

                    if ($im !== false) {
                        imagealphablending($im, false);
                        imagesavealpha($im, true);

                        if ($purpose === 'maskable') {
                            $bgHex = $settings['pwa_background_color'] ?? $station->secondary_color ?? '#0f172a';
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
                            imagecopyresampled($im, $source, $offset, $offset, 0, 0, $destSize, $destSize, imagesx($source), imagesy($source));
                        } else {
                            imagecopyresampled($im, $source, 0, 0, 0, 0, $size, $size, imagesx($source), imagesy($source));
                        }

                        ob_start();
                        imagepng($im);
                        $data = ob_get_clean();
                        imagedestroy($im);
                        imagedestroy($source);

                        return response($data)->header('Content-Type', 'image/png');
                    }
                    imagedestroy($source);
                }
            }
        }

        return $this->generateIcon($size, $purpose);
    }
}
