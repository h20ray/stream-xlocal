<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\SeoService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Modules\News\Services\Public\NewsSitemapBuilder;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Services\Analytics\TopChartService;

class SitemapController extends Controller
{
    /**
     * Display the main sitemap index.
     */
    public function index(NewsSitemapBuilder $newsSitemaps): Response
    {
        $appUrl = SeoService::getAuthoritativeAppUrl();

        $latestStation = RadioStation::public()->latest('updated_at')->first(['updated_at']);
        $latestStationDate = $latestStation?->updated_at?->toAtomString() ?? now()->toAtomString();
        $nowDate = now()->toAtomString();

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'.PHP_EOL;
        $xml .= '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.PHP_EOL;

        $xml .= '  <sitemap>'.PHP_EOL;
        $xml .= '    <loc>'.htmlspecialchars($appUrl.'/sitemap-static.xml', ENT_XML1).'</loc>'.PHP_EOL;
        $xml .= '    <lastmod>'.$nowDate.'</lastmod>'.PHP_EOL;
        $xml .= '  </sitemap>'.PHP_EOL;

        $xml .= '  <sitemap>'.PHP_EOL;
        $xml .= '    <loc>'.htmlspecialchars($appUrl.'/sitemap-categories.xml', ENT_XML1).'</loc>'.PHP_EOL;
        $xml .= '    <lastmod>'.$nowDate.'</lastmod>'.PHP_EOL;
        $xml .= '  </sitemap>'.PHP_EOL;

        $xml .= '  <sitemap>'.PHP_EOL;
        $xml .= '    <loc>'.htmlspecialchars($appUrl.'/sitemap-stations.xml', ENT_XML1).'</loc>'.PHP_EOL;
        $xml .= '    <lastmod>'.$latestStationDate.'</lastmod>'.PHP_EOL;
        $xml .= '  </sitemap>'.PHP_EOL;

        // One news sitemap per station whose newsroom is available.
        foreach ($newsSitemaps->indexEntries() as $entry) {
            $xml .= '  <sitemap>'.PHP_EOL;
            $xml .= '    <loc>'.htmlspecialchars($entry['loc'], ENT_XML1).'</loc>'.PHP_EOL;
            $xml .= '    <lastmod>'.$entry['lastmod'].'</lastmod>'.PHP_EOL;
            $xml .= '  </sitemap>'.PHP_EOL;
        }

        $xml .= '</sitemapindex>';

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=utf-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    /**
     * Display static pages sitemap.
     */
    public function staticPages(): Response
    {
        $appUrl = SeoService::getAuthoritativeAppUrl();
        $nowDate = now()->toAtomString();

        $pages = [
            ['path' => '/', 'priority' => '1.0', 'changefreq' => 'daily'],
            ['path' => '/discover', 'priority' => '0.8', 'changefreq' => 'daily'],
            ['path' => '/stations', 'priority' => '0.8', 'changefreq' => 'daily'],
        ];

        if (TopChartService::isAvailable()) {
            $pages[] = ['path' => '/top-chart', 'priority' => '0.7', 'changefreq' => 'daily'];
        }

        $pages[] = ['path' => '/contact', 'priority' => '0.5', 'changefreq' => 'monthly'];
        $pages[] = ['path' => '/for-radio-owners', 'priority' => '0.7', 'changefreq' => 'weekly'];
        $pages[] = ['path' => '/pro', 'priority' => '0.6', 'changefreq' => 'weekly'];
        $pages[] = ['path' => '/privacy', 'priority' => '0.3', 'changefreq' => 'monthly'];
        $pages[] = ['path' => '/terms', 'priority' => '0.3', 'changefreq' => 'monthly'];

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'.PHP_EOL;
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.PHP_EOL;

        foreach ($pages as $p) {
            $url = $p['path'] === '/' ? $appUrl.'/' : $appUrl.$p['path'];
            $xml .= '  <url>'.PHP_EOL;
            $xml .= '    <loc>'.htmlspecialchars($url, ENT_XML1).'</loc>'.PHP_EOL;
            $xml .= '    <lastmod>'.$nowDate.'</lastmod>'.PHP_EOL;
            $xml .= '    <changefreq>'.$p['changefreq'].'</changefreq>'.PHP_EOL;
            $xml .= '    <priority>'.$p['priority'].'</priority>'.PHP_EOL;
            $xml .= '  </url>'.PHP_EOL;
        }

        $xml .= '</urlset>';

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=utf-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    /**
     * Display directory categories (cities and genres) sitemap.
     */
    public function categories(): Response
    {
        $xml = Cache::remember('sitemap:categories', 3600, function (): string {
            return $this->buildCategoriesXml();
        });

        return $this->xmlResponse($xml);
    }

    /**
     * Display public radio stations sitemap with Google Image extension.
     */
    public function stations(Request $request): Response
    {
        $xml = Cache::remember('sitemap:stations', 1800, function (): string {
            return $this->buildStationsXml();
        });

        return $this->xmlResponse($xml);
    }

    private function buildCategoriesXml(): string
    {
        $appUrl = SeoService::getAuthoritativeAppUrl();
        $nowDate = now()->toAtomString();

        $cities = RadioStation::public()
            ->whereNotNull('city')
            ->where('city', '!=', '')
            ->distinct()
            ->pluck('city')
            ->map(fn ($c) => strtolower(trim((string) $c)))
            ->filter(fn ($c) => $c !== '')
            ->unique()
            ->sort()
            ->values();

        $genres = RadioStation::public()
            ->whereNotNull('genre')
            ->where('genre', '!=', '')
            ->distinct()
            ->pluck('genre')
            ->map(fn ($g) => strtolower(trim((string) $g)))
            ->filter(fn ($g) => $g !== '')
            ->unique()
            ->sort()
            ->values();

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'.PHP_EOL;
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.PHP_EOL;

        foreach ($cities as $city) {
            $url = $appUrl.'/city/'.rawurlencode($city);
            $xml .= '  <url>'.PHP_EOL;
            $xml .= '    <loc>'.htmlspecialchars($url, ENT_XML1).'</loc>'.PHP_EOL;
            $xml .= '    <lastmod>'.$nowDate.'</lastmod>'.PHP_EOL;
            $xml .= '    <changefreq>weekly</changefreq>'.PHP_EOL;
            $xml .= '    <priority>0.7</priority>'.PHP_EOL;
            $xml .= '  </url>'.PHP_EOL;
        }

        foreach ($genres as $genre) {
            $url = $appUrl.'/genre/'.rawurlencode($genre);
            $xml .= '  <url>'.PHP_EOL;
            $xml .= '    <loc>'.htmlspecialchars($url, ENT_XML1).'</loc>'.PHP_EOL;
            $xml .= '    <lastmod>'.$nowDate.'</lastmod>'.PHP_EOL;
            $xml .= '    <changefreq>weekly</changefreq>'.PHP_EOL;
            $xml .= '    <priority>0.7</priority>'.PHP_EOL;
            $xml .= '  </url>'.PHP_EOL;
        }

        $xml .= '</urlset>';

        return $xml;
    }

    private function buildStationsXml(): string
    {
        $stations = RadioStation::public()
            ->with(['routeAlias', 'activePromotions'])
            ->orderByDesc('id')
            ->lazy(200);

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'.PHP_EOL;
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">'.PHP_EOL;

        foreach ($stations as $station) {
            $url = $station->publicUrl();
            /** @var Carbon|null $updatedAt */
            $updatedAt = $station->updated_at;
            $lastmod = $updatedAt?->toAtomString() ?? now()->toAtomString();
            $isPriority = $station->isPremium() || $station->isVerified() || $station->isFeatured();
            $changefreq = $isPriority ? 'daily' : 'weekly';
            $priority = $isPriority ? '0.9' : '0.7';

            $xml .= '  <url>'.PHP_EOL;
            $xml .= '    <loc>'.htmlspecialchars($url, ENT_XML1).'</loc>'.PHP_EOL;
            $xml .= '    <lastmod>'.$lastmod.'</lastmod>'.PHP_EOL;
            $xml .= '    <changefreq>'.$changefreq.'</changefreq>'.PHP_EOL;
            $xml .= '    <priority>'.$priority.'</priority>'.PHP_EOL;

            $logo = $station->logo_url;
            if (! empty($logo)) {
                $imageUrl = SeoService::resolveOgImage($logo);
                $xml .= '    <image:image>'.PHP_EOL;
                $xml .= '      <image:loc>'.htmlspecialchars($imageUrl, ENT_XML1).'</image:loc>'.PHP_EOL;
                $xml .= '      <image:title>'.htmlspecialchars($station->name, ENT_XML1).'</image:title>'.PHP_EOL;
                $xml .= '    </image:image>'.PHP_EOL;
            }

            $xml .= '  </url>'.PHP_EOL;
        }

        $xml .= '</urlset>';

        return $xml;
    }

    private function xmlResponse(string $xml): Response
    {
        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=utf-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
