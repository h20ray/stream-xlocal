<?php

namespace Tests\Feature\News\Public;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Modules\News\Models\NewsPost;
use SimpleXMLElement;
use Tests\Feature\News\Concerns\CreatesNewsroomStations;
use Tests\TestCase;

class NewsSitemapTest extends TestCase
{
    use CreatesNewsroomStations;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_sitemap_index_lists_only_available_newsrooms(): void
    {
        $this->createStation(['slug' => 'usmjaya']);
        $this->createStation(['slug' => 'free-fm'], premium: false);
        $this->createStation(['slug' => 'quiet-fm'], newsroomEnabled: false);
        $this->createStation(['slug' => 'hidden-fm', 'visibility' => 'private']);

        $content = (string) $this->get('/sitemap.xml')->assertOk()->getContent();
        $xml = new SimpleXMLElement($content);
        $locs = [];
        foreach ($xml->sitemap as $sitemap) {
            $locs[] = (string) $sitemap->loc;
        }

        $this->assertContains(config('app.url').'/usmjaya/berita/sitemap.xml', $locs);
        $this->assertStringNotContainsString('free-fm', $content);
        $this->assertStringNotContainsString('quiet-fm', $content);
        $this->assertStringNotContainsString('hidden-fm', $content);
        $this->assertStringContainsString('sitemap-stations.xml', $content);
    }

    public function test_station_news_sitemap_lists_visible_posts(): void
    {
        $station = $this->createStation(['slug' => 'usmjaya']);
        $visible = NewsPost::factory()->published()->create([
            'station_id' => $station->id,
            'featured_image_url' => 'https://media.xlocal.id/a.jpg',
        ]);
        $draft = NewsPost::factory()->create(['station_id' => $station->id]);

        $response = $this->get('/usmjaya/berita/sitemap.xml')->assertOk();
        $response->assertHeader('Content-Type', 'application/xml; charset=utf-8');
        $xml = new SimpleXMLElement((string) $response->getContent());

        $locs = [];
        foreach ($xml->url as $url) {
            $locs[] = (string) $url->loc;
        }

        $base = config('app.url').'/usmjaya/berita';
        $this->assertSame([$base, $base.'/'.$visible->slug], $locs);
        $this->assertStringNotContainsString($draft->slug, (string) $response->getContent());
        $this->assertStringContainsString('<image:loc>https://media.xlocal.id/a.jpg</image:loc>', (string) $response->getContent());
    }

    public function test_station_news_sitemap_404s_when_newsroom_unavailable(): void
    {
        $this->createStation(['slug' => 'free-fm'], premium: false);

        $this->get('/free-fm/berita/sitemap.xml')->assertNotFound();
    }
}
