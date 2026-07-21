<?php

namespace App\Http\Controllers;

use App\Models\RouteAlias;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Modules\Radio\Models\RadioStation;

class PwaController extends Controller
{
    /**
     * Serve the dynamically generated PWA manifest.json.
     */
    public function manifest(): JsonResponse
    {
        $stationId = request()->query('station_id');
        if ($stationId && is_numeric($stationId)) {
            $station = RadioStation::find($stationId);
            if ($station instanceof RadioStation && $station->isPremium()) {
                return $this->generateStationManifest($station);
            }
        }

        $siteTitle = Setting::get('site_title', config('app.name', 'Stream xLocal'));
        $siteIcon = Setting::get('site_icon');

        $pwaName = Setting::get('pwa_name') ?: $siteTitle;
        $pwaShortName = Setting::get('pwa_short_name') ?: $siteTitle;
        $pwaDescription = Setting::get('pwa_description') ?: Setting::get('radio_seo_default_description', 'Stream live radio stations local to you.');
        $pwaThemeColor = Setting::get('pwa_theme_color', '#4f46e5');
        $pwaBackgroundColor = Setting::get('pwa_background_color', '#0f172a');
        $pwaDisplay = Setting::get('pwa_display', 'standalone');
        $pwaOrientation = Setting::get('pwa_orientation', 'any');

        $icons = [];

        if ($siteIcon) {
            $icons[] = [
                'src' => $siteIcon,
                'sizes' => 'any',
                'type' => 'image/png',
                'purpose' => 'any',
            ];
        }

        // Add dynamic high-res icons
        $icons[] = [
            'src' => route('pwa.icon', ['size' => 192]),
            'sizes' => '192x192',
            'type' => 'image/png',
            'purpose' => 'any',
        ];
        $icons[] = [
            'src' => route('pwa.icon', ['size' => 512]),
            'sizes' => '512x512',
            'type' => 'image/png',
            'purpose' => 'any',
        ];
        $icons[] = [
            'src' => route('pwa.maskable-icon', ['size' => 512]),
            'sizes' => '512x512',
            'type' => 'image/png',
            'purpose' => 'maskable',
        ];

        $manifest = [
            'name' => $pwaName,
            'short_name' => $pwaShortName,
            'description' => $pwaDescription,
            'start_url' => '/',
            'display' => $pwaDisplay,
            'orientation' => $pwaOrientation,
            'background_color' => $pwaBackgroundColor,
            'theme_color' => $pwaThemeColor,
            'icons' => $icons,
        ];

        return response()->json($manifest)
            ->header('Content-Type', 'application/manifest+json');
    }

    /**
     * Generate PWA manifest for a specific premium station.
     */
    private function generateStationManifest(RadioStation $station): JsonResponse
    {
        $settings = $station->settings_json ?? [];
        $pwaName = $settings['pwa_name'] ?? $station->name;
        $pwaShortName = $settings['pwa_short_name'] ?? $station->name;
        $pwaDescription = $settings['pwa_description'] ?? ($station->description ?: "Listen to {$station->name} live streaming.");

        $logo = $station->logo_url;
        if ($logo && ! str_starts_with($logo, 'http://') && ! str_starts_with($logo, 'https://')) {
            $logo = url($logo);
        }

        $icons = [];
        if ($logo) {
            $icons[] = [
                'src' => $logo,
                'sizes' => 'any',
                'type' => 'image/png',
                'purpose' => 'any',
            ];
        } else {
            $icons[] = [
                'src' => route('pwa.icon', ['size' => 192]),
                'sizes' => '192x192',
                'type' => 'image/png',
                'purpose' => 'any',
            ];
            $icons[] = [
                'src' => route('pwa.icon', ['size' => 512]),
                'sizes' => '512x512',
                'type' => 'image/png',
                'purpose' => 'any',
            ];
        }

        $station->load('routeAlias');
        /** @var RouteAlias|null $routeAlias */
        $routeAlias = $station->routeAlias;
        $alias = $routeAlias?->alias;
        $startUrl = $alias ? '/'.$alias : '/radio/'.strtolower($station->country ?: 'intl').'/'.$station->slug;

        $manifest = [
            'name' => $pwaName,
            'short_name' => $pwaShortName,
            'description' => $pwaDescription,
            'start_url' => $startUrl,
            'display' => 'standalone',
            'orientation' => 'any',
            'background_color' => $station->secondary_color ?: '#0f172a',
            'theme_color' => $station->primary_color ?: '#4f46e5',
            'icons' => $icons,
        ];

        return response()->json($manifest)
            ->header('Content-Type', 'application/manifest+json');
    }

    /**
     * Serve a dynamically generated PNG icon with transparent background.
     */
    public function icon(int $size): Response
    {
        return $this->generateIcon($size, 'any');
    }

    /**
     * Serve a dynamically generated maskable PNG icon with background color.
     */
    public function maskableIcon(int $size): Response
    {
        return $this->generateIcon($size, 'maskable');
    }

    /**
     * Render the offline page.
     */
    public function offline(): Response
    {
        return response(view('offline'));
    }

    /**
     * Helper to draw a beautiful audio wave icon using GD.
     */
    private function generateIcon(int $size, string $purpose): Response
    {
        // Enforce safety limits
        if ($size < 16 || $size > 1024) {
            $size = 512;
        }

        if (! function_exists('imagecreatetruecolor')) {
            $svg = file_get_contents(public_path('favicon.svg'));

            return response($svg === false ? '' : $svg)
                ->header('Content-Type', 'image/svg+xml');
        }

        $im = @imagecreatetruecolor($size, $size);
        if (! $im) {
            $svg = file_get_contents(public_path('favicon.svg'));

            return response($svg === false ? '' : $svg)
                ->header('Content-Type', 'image/svg+xml');
        }

        imagealphablending($im, false);
        imagesavealpha($im, true);

        if ($purpose === 'maskable') {
            // Dark slate background
            $bg = (int) imagecolorallocate($im, 15, 23, 42); // #0f172a
            imagefill($im, 0, 0, $bg);
        } else {
            // Transparent background
            $bg = (int) imagecolorallocatealpha($im, 0, 0, 0, 127);
            imagefill($im, 0, 0, $bg);
        }

        imagealphablending($im, true);

        $center = $size / 2;

        // Indigo 600 (#4f46e5)
        $colorBrand = (int) imagecolorallocate($im, 79, 70, 229);
        // Pink 500 (#ec4899)
        $colorPink = (int) imagecolorallocate($im, 236, 72, 153);

        $barWidth = max(2, (int) ($size * 0.06));
        $spacing = max(2, (int) ($size * 0.05));
        $barHeights = [0.4, 0.6, 0.8, 0.6, 0.4];

        for ($i = 0; $i < 5; $i++) {
            $x = $center + ($i - 2) * ($barWidth + $spacing);
            $h = $size * 0.5 * $barHeights[$i];
            $y1 = $center - $h / 2;
            $y2 = $center + $h / 2;

            imagefilledrectangle(
                $im,
                (int) ($x - $barWidth / 2),
                (int) $y1,
                (int) ($x + $barWidth / 2),
                (int) $y2,
                $i % 2 === 0 ? $colorBrand : $colorPink
            );
        }

        if ($purpose === 'maskable') {
            for ($r = 0; $r < 4; $r++) {
                imagearc(
                    $im,
                    (int) $center,
                    (int) $center,
                    (int) ($size * 0.88 - $r),
                    (int) ($size * 0.88 - $r),
                    0,
                    360,
                    $colorBrand
                );
            }
        }

        ob_start();
        imagepng($im);
        $data = ob_get_clean();
        imagedestroy($im);

        return response($data)
            ->header('Content-Type', 'image/png');
    }
}
