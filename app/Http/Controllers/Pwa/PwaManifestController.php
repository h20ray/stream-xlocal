<?php

namespace App\Http\Controllers\Pwa;

use App\Http\Controllers\Controller;
use App\Models\RouteAlias;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Modules\Radio\Models\RadioStation;

class PwaManifestController extends Controller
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
        $pwaIcon = Setting::get('pwa_icon') ?: $siteIcon;

        $pwaName = Setting::get('pwa_name') ?: $siteTitle;
        $pwaShortName = Setting::get('pwa_short_name') ?: $siteTitle;
        $pwaDescription = Setting::get('pwa_description') ?: Setting::get('radio_seo_default_description', 'Stream live radio stations local to you.');
        $pwaThemeColor = Setting::get('pwa_theme_color', '#4f46e5');
        $pwaBackgroundColor = Setting::get('pwa_background_color', '#0f172a');
        $pwaDisplay = Setting::get('pwa_display', 'standalone');
        $pwaOrientation = Setting::get('pwa_orientation', 'any');
        $pwaIcon = Setting::get('pwa_icon') ?: Setting::get('site_icon');
        $icons = [];

        if ($pwaIcon) {
            $icons[] = [
                'src' => route('pwa.icon', ['size' => 192]),
                'sizes' => '192x192',
                'type' => 'image/png',
                'purpose' => 'any',
            ];
            $icons[] = [
                'src' => route('pwa.maskable-icon', ['size' => 192]),
                'sizes' => '192x192',
                'type' => 'image/png',
                'purpose' => 'maskable',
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
            $icons[] = [
                'src' => $pwaIcon,
                'sizes' => 'any',
                'type' => 'image/png',
                'purpose' => 'any',
            ];
        } else {
            $icons[] = [
                'src' => asset('icon-192.png'),
                'sizes' => '192x192',
                'type' => 'image/png',
                'purpose' => 'any',
            ];
            $icons[] = [
                'src' => asset('icon-192-maskable.png'),
                'sizes' => '192x192',
                'type' => 'image/png',
                'purpose' => 'maskable',
            ];
            $icons[] = [
                'src' => asset('icon-512.png'),
                'sizes' => '512x512',
                'type' => 'image/png',
                'purpose' => 'any',
            ];
            $icons[] = [
                'src' => asset('icon-512-maskable.png'),
                'sizes' => '512x512',
                'type' => 'image/png',
                'purpose' => 'maskable',
            ];
        }

        $iconPath = (string) (parse_url($pwaIcon ?? '', PHP_URL_PATH) ?? '');
        if ($pwaIcon && str_ends_with(strtolower($iconPath), '.svg')) {
            $icons[] = [
                'src' => $pwaIcon,
                'sizes' => 'any',
                'type' => 'image/svg+xml',
                'purpose' => 'any',
            ];
        } else {
            $icons[] = [
                'src' => asset('favicon.svg'),
                'sizes' => 'any',
                'type' => 'image/svg+xml',
                'purpose' => 'any',
            ];
        }

        $manifest = [
            'id' => '/',
            'name' => $pwaName,
            'short_name' => $pwaShortName,
            'description' => $pwaDescription,
            'start_url' => '/',
            'scope' => '/',
            'display' => $pwaDisplay,
            'orientation' => $pwaOrientation,
            'categories' => ['music', 'entertainment'],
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

        $customIconPath = $settings['pwa_icon_url'] ?? null;
        $customIconUrl = null;
        if ($customIconPath) {
            if (preg_match('#/?storage/(.+)$#', $customIconPath, $matches)) {
                $path = $matches[1];
                $localFilePath = storage_path('app/public/'.ltrim($path, '/'));
                $prodUrl = config('filesystems.production_storage_url');

                if (! file_exists($localFilePath) && ! empty($prodUrl)) {
                    $customIconUrl = rtrim((string) $prodUrl, '/').'/storage/'.ltrim($path, '/');
                } else {
                    $customIconUrl = asset('storage/'.$path);
                }
            } else {
                $customIconUrl = str_starts_with($customIconPath, 'http://') || str_starts_with($customIconPath, 'https://')
                    ? $customIconPath
                    : url($customIconPath);
            }
        }

        $logo = $station->logo_url;
        if ($logo && ! str_starts_with($logo, 'http://') && ! str_starts_with($logo, 'https://')) {
            $logo = url($logo);
        }

        $icons = [];
        if ($customIconUrl || $logo) {
            $icons[] = [
                'src' => route('pwa.station-icon', ['station' => $station->id, 'size' => 192]),
                'sizes' => '192x192',
                'type' => 'image/png',
                'purpose' => 'any',
            ];
            $icons[] = [
                'src' => route('pwa.station-icon-maskable', ['station' => $station->id, 'size' => 192]),
                'sizes' => '192x192',
                'type' => 'image/png',
                'purpose' => 'maskable',
            ];
            $icons[] = [
                'src' => route('pwa.station-icon', ['station' => $station->id, 'size' => 512]),
                'sizes' => '512x512',
                'type' => 'image/png',
                'purpose' => 'any',
            ];
            $icons[] = [
                'src' => route('pwa.station-icon-maskable', ['station' => $station->id, 'size' => 512]),
                'sizes' => '512x512',
                'type' => 'image/png',
                'purpose' => 'maskable',
            ];
            $iconTarget = $customIconUrl ?: $logo;
            $iconPath = (string) (parse_url($iconTarget, PHP_URL_PATH) ?? '');
            $iconType = 'image/png';
            if (str_ends_with(strtolower($iconPath), '.svg')) {
                $iconType = 'image/svg+xml';
            } elseif (str_ends_with(strtolower($iconPath), '.webp')) {
                $iconType = 'image/webp';
            } elseif (str_ends_with(strtolower($iconPath), '.jpg') || str_ends_with(strtolower($iconPath), '.jpeg')) {
                $iconType = 'image/jpeg';
            }

            $icons[] = [
                'src' => $iconTarget,
                'sizes' => 'any',
                'type' => $iconType,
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
                'src' => route('pwa.maskable-icon', ['size' => 192]),
                'sizes' => '192x192',
                'type' => 'image/png',
                'purpose' => 'maskable',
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
        }

        $station->load('routeAlias');
        /** @var RouteAlias|null $routeAlias */
        $routeAlias = $station->routeAlias;
        $alias = $routeAlias?->alias;
        $startUrl = $alias ? '/'.$alias : '/radio/'.strtolower($station->country ?: 'intl').'/'.$station->slug;

        $manifest = [
            'id' => $startUrl,
            'name' => $pwaName,
            'short_name' => $pwaShortName,
            'description' => $pwaDescription,
            'start_url' => $startUrl,
            'scope' => $startUrl,
            'display' => 'standalone',
            'orientation' => 'any',
            'categories' => ['music', 'entertainment'],
            'background_color' => $settings['pwa_background_color'] ?? $station->secondary_color ?? '#0f172a',
            'theme_color' => $settings['pwa_theme_color'] ?? $station->primary_color ?? '#4f46e5',
            'icons' => $icons,
        ];

        return response()->json($manifest)
            ->header('Content-Type', 'application/manifest+json');
    }
}
