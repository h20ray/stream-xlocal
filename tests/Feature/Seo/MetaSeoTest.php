<?php

declare(strict_types=1);

namespace Tests\Feature\Seo;

use App\Models\RouteAlias;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Models\RadioStationPromotion;
use Tests\TestCase;

class MetaSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_has_seo_meta_and_organization_json_ld(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $content = (string) $response->getContent();

        $this->assertStringContainsString('<link rel="canonical" href="'.url('/').'/">', $content);
        $this->assertStringContainsString('<meta name="robots" content="index, follow">', $content);
        $this->assertStringContainsString('"@type":"Organization"', $content);
        $this->assertStringContainsString('"@type":"WebSite"', $content);
        $this->assertStringContainsString('SearchAction', $content);
    }

    public function test_station_profile_has_station_meta_canonical_and_json_ld(): void
    {
        $station = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Prambors FM',
            'slug' => 'prambors-fm',
            'country' => 'id',
            'city' => 'Jakarta',
            'genre' => 'Hits',
            'frequency' => '102.2 FM',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://stream.test/prambors.mp3',
        ]);

        $response = $this->get('/radio/id/prambors-fm');

        $response->assertOk();
        $content = (string) $response->getContent();

        $this->assertStringContainsString('<link rel="canonical" href="'.url('/radio/id/prambors-fm').'">', $content);
        $this->assertStringContainsString('Prambors FM - Live Radio Jakarta', $content);
        $this->assertStringContainsString('"@type":"RadioStation"', $content);
        $this->assertStringContainsString('"@type":"ListenAction"', $content);
        $this->assertStringContainsString('"@type":"BreadcrumbList"', $content);
    }

    public function test_route_alias_station_has_station_meta_canonical_and_json_ld(): void
    {
        $station = RadioStation::create([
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
            'model_id' => $station->id,
        ]);

        RadioStationPromotion::create([
            'station_id' => $station->id,
            'type' => 'premium',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
        ]);

        $response = $this->get('/niskala');

        $response->assertOk();
        $content = (string) $response->getContent();

        $this->assertStringContainsString('<link rel="canonical" href="'.url('/niskala').'">', $content);
        $this->assertStringContainsString('Niskala Radio', $content);
        $this->assertStringContainsString('"@type":"RadioStation"', $content);
    }

    public function test_discover_page_has_noindex_on_search_query(): void
    {
        $response = $this->get('/discover?q=rock');

        $response->assertOk();
        $content = (string) $response->getContent();

        $this->assertStringContainsString('<meta name="robots" content="noindex, follow">', $content);
    }

    public function test_city_and_genre_directory_hubs_have_canonical_url(): void
    {
        RadioStation::create([
            'provider' => 'manual',
            'name' => 'Bandung Pop FM',
            'slug' => 'bandung-pop-fm',
            'country' => 'id',
            'city' => 'Bandung',
            'genre' => 'Pop',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://stream.test/pop.mp3',
        ]);

        $cityResponse = $this->get('/city/bandung');
        $cityResponse->assertOk();
        $cityContent = (string) $cityResponse->getContent();
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/city/bandung').'">', $cityContent);
        $this->assertStringContainsString('Stasiun Radio di Bandung', $cityContent);
        $cityResponse->assertInertia(fn ($page) => $page
            ->component('front/Discover')
            ->has('stations.data', 1)
            ->where('stations.data.0.name', 'Bandung Pop FM')
        );

        $genreResponse = $this->get('/genre/pop');
        $genreResponse->assertOk();
        $genreContent = (string) $genreResponse->getContent();
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/genre/pop').'">', $genreContent);
        $this->assertStringContainsString('Radio Pop Indonesia', $genreContent);
        $genreResponse->assertInertia(fn ($page) => $page
            ->component('front/Discover')
            ->has('stations.data', 1)
            ->where('stations.data.0.name', 'Bandung Pop FM')
        );
    }

    public function test_robots_txt_contains_sitemap_directive_and_protected_routes(): void
    {
        $response = $this->get('/robots.txt');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/plain; charset=utf-8');
        $robotsContent = (string) $response->getContent();

        $this->assertStringContainsString('Allow: /', $robotsContent);
        $this->assertStringContainsString('Sitemap: '.url('/sitemap.xml'), $robotsContent);
        $this->assertStringContainsString('Disallow: /admin/', $robotsContent);
        $this->assertStringContainsString('Disallow: /partner/', $robotsContent);
    }
}
