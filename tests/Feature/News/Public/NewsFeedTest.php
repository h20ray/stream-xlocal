<?php

namespace Tests\Feature\News\Public;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Modules\News\Models\NewsCategory;
use Modules\News\Models\NewsPost;
use Modules\News\Models\NewsTag;
use SimpleXMLElement;
use Tests\Feature\News\Concerns\CreatesNewsroomStations;
use Tests\TestCase;

class NewsFeedTest extends TestCase
{
    use CreatesNewsroomStations;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_rss_feed_is_valid_rss_with_full_items(): void
    {
        $station = $this->createStation(['slug' => 'usmjaya']);
        $category = NewsCategory::factory()->create(['station_id' => $station->id, 'name' => 'Daerah', 'slug' => 'daerah']);
        $tag = NewsTag::factory()->create(['station_id' => $station->id, 'name' => 'Banjir', 'slug' => 'banjir']);
        $post = NewsPost::factory()->published()->create([
            'station_id' => $station->id,
            'author_id' => User::factory()->create(['name' => 'Siti'])->id,
            'title' => 'Air naik & warga mengungsi',
            'slug' => 'air-naik',
            'excerpt' => 'Ringkasan singkat.',
            'body' => '<p>Isi <strong>lengkap</strong> berita ]]> aman.</p><img src="https://example.com/inline.png">',
            'featured_image_url' => 'https://media.xlocal.id/usmjaya/uploads/banjir.webp',
            'published_at' => '2026-12-10 14:05:00',
        ]);
        $post->categories()->attach($category);
        $post->tags()->attach($tag);
        NewsPost::factory()->published()->create(['station_id' => $station->id, 'published_at' => '2026-12-09 08:00:00']);
        NewsPost::factory()->create(['station_id' => $station->id, 'title' => 'Draft only']);

        $response = $this->get('/usmjaya/berita/rss.xml');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/rss+xml; charset=utf-8');
        $this->assertStringContainsString('max-age=600', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('public', (string) $response->headers->get('Cache-Control'));
        $this->assertNotEmpty($response->headers->get('ETag'));

        $xml = new SimpleXMLElement((string) $response->getContent());
        $this->assertSame('2.0', (string) $xml['version']);
        $this->assertCount(2, $xml->channel->item);
        $this->assertStringNotContainsString('Draft only', (string) $response->getContent());

        $item = $xml->channel->item[0];
        $url = config('app.url').'/usmjaya/berita/air-naik';
        $this->assertSame('Air naik & warga mengungsi', (string) $item->title);
        $this->assertSame($url, (string) $item->link);
        $this->assertSame($url, (string) $item->guid);
        $this->assertSame('Thu, 10 Dec 2026 14:05:00 +0700', (string) $item->pubDate);
        $this->assertSame('2026-12-10T07:05:00+00:00', gmdate('c', strtotime((string) $item->pubDate)));
        $this->assertSame('Ringkasan singkat.', (string) $item->description);
        $this->assertSame(['Daerah', 'Banjir'], array_map('strval', iterator_to_array($item->category, false)));

        $content = $item->children('http://purl.org/rss/1.0/modules/content/');
        $this->assertSame((string) $post->fresh()->body, (string) $content->encoded);
        $this->assertSame('Siti', (string) $item->children('http://purl.org/dc/elements/1.1/')->creator);

        $media = $item->children('http://search.yahoo.com/mrss/')->content;
        $this->assertSame('https://media.xlocal.id/usmjaya/uploads/banjir.webp', (string) $media->attributes()->url);
        $this->assertSame('image/webp', (string) $item->enclosure['type']);
        $this->assertSame('https://media.xlocal.id/usmjaya/uploads/banjir.webp', (string) $item->enclosure['url']);

        // The mobile parser takes the first item child with a url attribute.
        $firstWithUrl = null;
        foreach ($item->xpath('*') as $child) {
            if (isset($child['url'])) {
                $firstWithUrl = $child->getName();
                break;
            }
        }
        $this->assertSame('content', $firstWithUrl);
    }

    public function test_rss_supports_conditional_requests(): void
    {
        $station = $this->createStation(['slug' => 'usmjaya']);
        NewsPost::factory()->published()->create(['station_id' => $station->id]);

        $etag = $this->get('/usmjaya/berita/rss.xml')->headers->get('ETag');

        $this->withHeaders(['If-None-Match' => $etag])
            ->get('/usmjaya/berita/rss.xml')
            ->assertStatus(304);
    }

    public function test_rss_reflects_new_and_edited_posts_without_waiting_for_the_cache(): void
    {
        $station = $this->createStation(['slug' => 'usmjaya']);
        $post = NewsPost::factory()->published()->create(['station_id' => $station->id, 'title' => 'Judul Lama']);

        $this->get('/usmjaya/berita/rss.xml')->assertSee('Judul Lama');

        $post->update(['title' => 'Judul Baru']);
        NewsPost::factory()->published()->create(['station_id' => $station->id, 'title' => 'Berita Tambahan']);

        $this->get('/usmjaya/berita/rss.xml')
            ->assertSee('Judul Baru')
            ->assertSee('Berita Tambahan')
            ->assertDontSee('Judul Lama');
    }

    public function test_rss_is_limited_to_thirty_items(): void
    {
        $station = $this->createStation(['slug' => 'usmjaya']);
        NewsPost::factory()->published()->count(32)->create(['station_id' => $station->id]);

        $xml = new SimpleXMLElement((string) $this->get('/usmjaya/berita/rss.xml')->getContent());

        $this->assertCount(30, $xml->channel->item);
    }
}
