<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Modules\Radio\Models\RadioStation;

class SeoService
{
    /**
     * Request-scoped memo of setting lookups to avoid re-querying the same
     * setting key several times per page render. Each HTTP request is its own
     * PHP process, so the cache never grows stale within a request.
     *
     * @var array<string, string|null>
     */
    private static array $settingCache = [];

    /**
     * Read a setting once per request, cached for subsequent reads.
     */
    protected static function setting(string $key, ?string $default = null): ?string
    {
        return self::$settingCache[$key] ??= Setting::get($key, $default);
    }

    /**
     * Share SEO view variables for the application homepage.
     *
     * @param  Collection<int, RadioStation>|null  $featuredStations
     * @param  Collection<int, RadioStation>|null  $latestStations
     */
    public static function forHome(?Collection $featuredStations = null, ?Collection $latestStations = null): void
    {
        $appUrl = self::getAuthoritativeAppUrl();
        $siteTitle = self::setting('site_title', config('app.name', 'xLocal'));

        $seoTitle = self::setting('radio_seo_default_title')
            ?: "{$siteTitle} - Dengarkan Radio Streaming Indonesia Terlengkap & Live";

        $seoDescription = self::setting('radio_seo_default_description')
            ?: 'Dengarkan siaran live streaming radio favorit dari seluruh kota di Indonesia secara gratis. Streaming lancar, suara jernih, dan pilihan stasiun terlengkap di xLocal.';

        $seoKeywords = self::setting('radio_seo_meta_keywords', 'radio streaming, radio indonesia, live radio, radio online, xlocal');
        $seoOgImage = self::resolveOgImage(self::setting('radio_seo_default_og_image'));
        $canonicalUrl = $appUrl.'/';

        $siteIcon = self::setting('site_icon');
        $logoUrl = $siteIcon ? url($siteIcon) : ($seoOgImage ?: null);

        $jsonLd = [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'Organization',
                    '@id' => $appUrl.'/#organization',
                    'name' => $siteTitle,
                    'url' => $appUrl,
                    'logo' => $logoUrl,
                ],
                [
                    '@type' => 'WebSite',
                    '@id' => $appUrl.'/#website',
                    'url' => $appUrl,
                    'name' => $siteTitle,
                    'publisher' => ['@id' => $appUrl.'/#organization'],
                    'potentialAction' => [
                        '@type' => 'SearchAction',
                        'target' => $appUrl.'/discover?q={search_term_string}',
                        'query-input' => 'required name=search_term_string',
                    ],
                ],
            ],
        ];

        self::share([
            'seoTitle' => $seoTitle,
            'seoDescription' => $seoDescription,
            'seoKeywords' => $seoKeywords,
            'seoOgImage' => $seoOgImage,
            'seoOgType' => 'website',
            'seoCanonical' => $canonicalUrl,
            'seoUrl' => $canonicalUrl,
            'seoRobots' => 'index, follow',
            'seoJsonLd' => $jsonLd,
        ]);
    }

    /**
     * Share SEO view variables for an individual station profile.
     */
    public static function forStation(RadioStation $station): void
    {
        $appUrl = self::getAuthoritativeAppUrl();
        $siteTitle = self::setting('site_title', config('app.name', 'xLocal'));
        $canonicalUrl = $station->publicUrl();

        // 1. Detect active track from metadata cache if available
        $cache = $station->relationLoaded('metadataCache') ? $station->metadataCache : $station->metadataCache()->first();
        $nowPlaying = ($cache && $cache->title && $cache->title !== 'Offline' && $cache->title !== 'Unknown')
            ? "{$cache->title} - {$cache->artist}"
            : null;

        // 2. Generate optimized SEO Title
        if (! empty($station->seo_title)) {
            $seoTitle = $station->seo_title;
        } elseif ($nowPlaying) {
            $seoTitle = "{$nowPlaying} | Live on {$station->name} - {$siteTitle}";
        } else {
            $locationPart = $station->city ? " - Live Radio {$station->city}" : ' - Radio Online Indonesia';
            $seoTitle = "{$station->name}{$locationPart} | {$siteTitle}";
        }

        // 3. Generate concise meta description (~155 chars)
        if (! empty($station->seo_description)) {
            $seoDescription = $station->seo_description;
        } elseif (! empty($station->description)) {
            $cleanDesc = trim(strip_tags((string) $station->description));
            $seoDescription = Str::limit($cleanDesc, 155, '...');
        } else {
            $freqText = $station->frequency ? " ({$station->frequency})" : '';
            $cityText = $station->city ? " dari {$station->city}" : '';
            $genreText = $station->genre ?: 'pilihan';
            $seoDescription = "Dengarkan siaran live streaming {$station->name}{$freqText}{$cityText}. Siaran musik {$genreText} dan hiburan online kualitas jernih di xLocal.";
        }

        // 4. Resolve og:image
        $rawImage = $station->banner_url ?: ($station->cover_url ?: ($station->logo_url ?: self::setting('radio_seo_default_og_image', '')));
        $seoOgImage = self::resolveOgImage($rawImage);

        // 5. Keywords
        $keywords = array_filter([
            $station->name,
            $station->frequency ? "radio {$station->frequency}" : null,
            $station->city ? "radio {$station->city}" : null,
            $station->genre ? "radio {$station->genre}" : null,
            'radio streaming',
            'live streaming',
            self::setting('radio_seo_meta_keywords'),
        ]);
        $seoKeywords = implode(', ', array_unique($keywords));

        // 6. Schema.org JSON-LD
        $rawLogo = $station->logo_url ?: self::setting('site_icon');
        $logoUrl = self::resolveOgImage($rawLogo);

        $jsonLd = [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'RadioStation',
                    '@id' => $canonicalUrl.'#station',
                    'name' => $station->name,
                    'url' => $canonicalUrl,
                    'logo' => $logoUrl,
                    'image' => $seoOgImage ?: $logoUrl,
                    'description' => $seoDescription,
                    'broadcastFrequency' => $station->frequency,
                    'address' => [
                        '@type' => 'PostalAddress',
                        'addressLocality' => $station->city ?: 'Indonesia',
                        'addressCountry' => $station->country ?: 'ID',
                    ],
                    'potentialAction' => [
                        '@type' => 'ListenAction',
                        'target' => [
                            [
                                '@type' => 'EntryPoint',
                                'urlTemplate' => $canonicalUrl,
                                'actionPlatform' => [
                                    'http://schema.org/DesktopWebPlatform',
                                    'http://schema.org/MobileWebPlatform',
                                ],
                            ],
                        ],
                    ],
                ],
                [
                    '@type' => 'BreadcrumbList',
                    '@id' => $canonicalUrl.'#breadcrumb',
                    'itemListElement' => [
                        [
                            '@type' => 'ListItem',
                            'position' => 1,
                            'name' => 'Home',
                            'item' => $appUrl,
                        ],
                        [
                            '@type' => 'ListItem',
                            'position' => 2,
                            'name' => $station->city ? "Radio {$station->city}" : 'Discover',
                            'item' => $station->city ? $appUrl.'/city/'.rawurlencode(strtolower($station->city)) : $appUrl.'/discover',
                        ],
                        [
                            '@type' => 'ListItem',
                            'position' => 3,
                            'name' => $station->name,
                            'item' => $canonicalUrl,
                        ],
                    ],
                ],
            ],
        ];

        self::share([
            'seoTitle' => $seoTitle,
            'seoDescription' => $seoDescription,
            'seoKeywords' => $seoKeywords,
            'seoOgImage' => $seoOgImage,
            'seoOgType' => 'music.radio_station',
            'seoCanonical' => $canonicalUrl,
            'seoUrl' => $canonicalUrl,
            'seoRobots' => 'index, follow',
            'seoJsonLd' => $jsonLd,
        ]);
    }

    /**
     * Share SEO view variables for the discover / browse page.
     */
    public static function forDiscover(
        ?string $city = null,
        ?string $genre = null,
        ?string $query = null,
        ?int $total = null,
    ): void {
        $appUrl = self::getAuthoritativeAppUrl();
        $siteTitle = self::setting('site_title', config('app.name', 'xLocal'));
        $seoOgImage = self::resolveOgImage(self::setting('radio_seo_default_og_image'));

        // If on the /stations directory route without query parameters
        if (request()->routeIs('stations') && empty($query) && empty($city) && empty($genre)) {
            $seoTitle = "Direktori Stasiun Radio Indonesia - Streaming Live | {$siteTitle}";
            $seoDescription = "Jelajahi direktori lengkap stasiun radio streaming di seluruh Indonesia secara gratis dengan kualitas audio jernih di {$siteTitle}.";
            $canonicalUrl = $appUrl.'/stations';
            $seoRobots = 'index, follow';
        } elseif (! empty($query)) {
            $seoTitle = "Cari: \"{$query}\" - {$siteTitle}";
            $seoDescription = "Hasil pencarian siaran radio untuk kata kunci \"{$query}\" di {$siteTitle}.";
            $canonicalUrl = $appUrl.'/discover';
            $seoRobots = 'noindex, follow';
        } elseif (! empty($city) && empty($genre)) {
            $cityTitle = Str::title($city);
            $seoTitle = "Stasiun Radio di {$cityTitle} - Live Streaming | {$siteTitle}";
            $seoDescription = "Daftar stasiun radio streaming online dari kota {$cityTitle} terlengkap. Dengarkan siaran live lokal gratis dengan audio jernih di {$siteTitle}.";
            $canonicalUrl = $appUrl.'/city/'.rawurlencode(strtolower($city));
            $seoRobots = 'index, follow';
        } elseif (! empty($genre) && empty($city)) {
            $genreTitle = Str::title($genre);
            $seoTitle = "Radio {$genreTitle} Indonesia - Streaming Online | {$siteTitle}";
            $seoDescription = "Dengarkan siaran radio online musik {$genreTitle} terbaik di Indonesia secara langsung dengan kualitas audio jernih di {$siteTitle}.";
            $canonicalUrl = $appUrl.'/genre/'.rawurlencode(strtolower($genre));
            $seoRobots = 'index, follow';
        } elseif (! empty($city)) {
            $cityTitle = Str::title($city);
            $genreTitle = Str::title($genre);
            $seoTitle = "Radio {$genreTitle} di {$cityTitle} - Live Streaming | {$siteTitle}";
            $seoDescription = "Dengarkan radio {$genreTitle} siaran langsung dari kota {$cityTitle} dengan kualitas audio jernih gratis di {$siteTitle}.";
            $canonicalUrl = $appUrl.'/discover';
            $seoRobots = 'noindex, follow';
        } else {
            $seoTitle = "Jelajahi Stasiun Radio Indonesia - Streaming Live | {$siteTitle}";
            $seoDescription = 'Jelajahi dan dengarkan ribuan siaran radio streaming di Indonesia berdasarkan kota, genre, dan komunitas favoritmu di xLocal.';
            $canonicalUrl = $appUrl.'/discover';
            $seoRobots = 'index, follow';
        }

        $jsonLd = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                [
                    '@type' => 'ListItem',
                    'position' => 1,
                    'name' => 'Home',
                    'item' => $appUrl,
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => 'Discover',
                    'item' => $canonicalUrl,
                ],
            ],
        ];

        self::share([
            'seoTitle' => $seoTitle,
            'seoDescription' => $seoDescription,
            'seoKeywords' => self::setting('radio_seo_meta_keywords', 'discover radio, radio streaming, cari radio'),
            'seoOgImage' => $seoOgImage,
            'seoOgType' => 'website',
            'seoCanonical' => $canonicalUrl,
            'seoUrl' => $canonicalUrl,
            'seoRobots' => $seoRobots,
            'seoJsonLd' => $jsonLd,
        ]);
    }

    /**
     * Share SEO view variables for a static or custom page.
     */
    public static function forStaticPage(
        string $title,
        string $description,
        ?string $canonicalPath = null,
        string $robots = 'index, follow',
    ): void {
        $appUrl = self::getAuthoritativeAppUrl();
        $siteTitle = self::setting('site_title', config('app.name', 'xLocal'));
        $canonicalUrl = $canonicalPath ? $appUrl.'/'.ltrim($canonicalPath, '/') : $appUrl.'/'.ltrim(request()->path(), '/');

        self::share([
            'seoTitle' => "{$title} - {$siteTitle}",
            'seoDescription' => $description,
            'seoKeywords' => self::setting('radio_seo_meta_keywords', 'radio, live streaming'),
            'seoOgImage' => self::resolveOgImage(self::setting('radio_seo_default_og_image')),
            'seoOgType' => 'website',
            'seoCanonical' => $canonicalUrl,
            'seoUrl' => $canonicalUrl,
            'seoRobots' => $robots,
            'seoJsonLd' => null,
        ]);
    }

    /**
     * Resolve and qualify image URL for OpenGraph and Twitter cards.
     */
    public static function resolveOgImage(?string $url): string
    {
        if (empty($url)) {
            return '';
        }

        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
            return $url;
        }

        return url($url);
    }

    /**
     * Get the authoritative base application URL (strictly from config('app.url')).
     */
    public static function getAuthoritativeAppUrl(): string
    {
        $configured = (string) config('app.url', 'https://xlocal.id');

        return rtrim($configured, '/');
    }

    /**
     * Share array of data with all views.
     *
     * @param  array<string, mixed>  $data
     */
    protected static function share(array $data): void
    {
        foreach ($data as $key => $value) {
            View::share($key, $value);
        }
    }
}
