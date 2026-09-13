<?php

declare(strict_types=1);

namespace Tests\Feature\Seo;

use App\Models\RouteAlias;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Models\RadioStationPromotion;
use Tests\TestCase;

class SitemapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_sitemap_index_returns_valid_xml(): void
    {
        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml; charset=utf-8');
        $this->assertStringContainsString('<sitemapindex', (string) $response->getContent());
        $this->assertStringContainsString('sitemap-static.xml', (string) $response->getContent());
        $this->assertStringContainsString('sitemap-categories.xml', (string) $response->getContent());
        $this->assertStringContainsString('sitemap-stations.xml', (string) $response->getContent());
    }

    public function test_static_pages_sitemap_returns_valid_xml(): void
    {
        $response = $this->get('/sitemap-static.xml');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml; charset=utf-8');
        $this->assertStringContainsString('<urlset', (string) $response->getContent());
        $this->assertStringContainsString('/discover', (string) $response->getContent());
        $this->assertStringContainsString('/stations', (string) $response->getContent());
        $this->assertStringContainsString('/privacy', (string) $response->getContent());
        $this->assertStringContainsString('/terms', (string) $response->getContent());
    }

    public function test_categories_sitemap_returns_valid_xml(): void
    {
        RadioStation::create([
            'provider' => 'manual',
            'name' => 'Bandung Pop Station',
            'slug' => 'bandung-pop',
            'city' => 'Bandung',
            'genre' => 'Pop',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://stream.test/pop.mp3',
        ]);

        RadioStation::create([
            'provider' => 'manual',
            'name' => 'Second Bandung Station',
            'slug' => 'second-bandung',
            'city' => ' bandung ',
            'genre' => 'pop',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://stream.test/second.mp3',
        ]);

        $response = $this->get('/sitemap-categories.xml');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml; charset=utf-8');
        $content = (string) $response->getContent();
        $this->assertStringContainsString('/city/bandung', $content);
        $this->assertStringContainsString('/genre/pop', $content);
        $this->assertEquals(1, substr_count($content, '/city/bandung'));
        $this->assertEquals(1, substr_count($content, '/genre/pop'));
    }

    public function test_stations_sitemap_returns_canonical_urls_and_images(): void
    {
        // 1. Regular station
        $regularStation = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Prambors FM',
            'slug' => 'prambors-fm',
            'country' => 'id',
            'city' => 'Jakarta',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://stream.test/prambors.mp3',
            'logo_url' => 'https://example.com/logo.png',
        ]);

        // 2. Premium station with alias
        $premiumStation = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Niskala Radio',
            'slug' => 'niskala-radio',
            'country' => 'id',
            'city' => 'Denpasar',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://stream.test/niskala.mp3',
        ]);

        RouteAlias::create([
            'alias' => 'niskala',
            'model_type' => RadioStation::class,
            'model_id' => $premiumStation->id,
        ]);

        RadioStationPromotion::create([
            'station_id' => $premiumStation->id,
            'type' => 'premium',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
        ]);

        // 3. Draft/private station (must not appear)
        RadioStation::create([
            'provider' => 'manual',
            'name' => 'Draft Station',
            'slug' => 'draft-station',
            'status' => 'draft',
            'visibility' => 'private',
            'stream_url' => 'https://stream.test/draft.mp3',
        ]);

        $response = $this->get('/sitemap-stations.xml');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml; charset=utf-8');
        $content = (string) $response->getContent();

        // Regular station canonical path
        $this->assertStringContainsString('/radio/id/prambors-fm', $content);
        // Premium station alias path
        $this->assertStringContainsString('/niskala', $content);
        // Google Image extension for logo
        $this->assertStringContainsString('<image:loc>https://example.com/logo.png</image:loc>', $content);
        $this->assertStringContainsString('<image:title>Prambors FM</image:title>', $content);
        // Draft station must be excluded
        $this->assertStringNotContainsString('draft-station', $content);
    }
}
