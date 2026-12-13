<?php

namespace Tests\Feature\News\Public;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Modules\News\Models\NewsCategory;
use Modules\News\Models\NewsPost;
use Modules\News\Models\NewsTag;
use Modules\News\Services\Public\NewsApiPresenter;
use Modules\News\Services\Public\NewsCacheVersion;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Models\RadioStationPromotion;
use Tests\Feature\News\Concerns\CreatesNewsroomStations;
use Tests\TestCase;

class NewsApiTest extends TestCase
{
    use CreatesNewsroomStations;
    use RefreshDatabase;

    private const APP_UA = 'Dart/3.10 (dart:io)';

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    private function station(): RadioStation
    {
        return $this->createStation(['slug' => 'usm-jaya-fm'], newsPath: 'berita');
    }

    public function test_index_lists_public_cards_with_absolute_urls(): void
    {
        $station = $this->station();
        $category = NewsCategory::factory()->create(['station_id' => $station->id, 'name' => 'Kampus', 'slug' => 'kampus']);
        $post = NewsPost::factory()->published()->create([
            'station_id' => $station->id,
            'title' => 'Wisuda USM',
            'slug' => 'wisuda-usm',
            'featured_image_url' => 'https://media.xlocal.id/wisuda.webp',
            'published_at' => now()->subHour(),
        ]);
        $post->categories()->attach($category);
        NewsPost::factory()->create(['station_id' => $station->id, 'title' => 'Draft only']);
        NewsPost::factory()->scheduled()->create(['station_id' => $station->id, 'title' => 'Not yet']);

        $response = $this->getJson('/api/v1/stations/usm-jaya-fm/news');

        $response->assertOk()
            ->assertJsonPath('station.slug', 'usm-jaya-fm')
            ->assertJsonPath('station.news_url', config('app.url').'/usm-jaya-fm/berita')
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.slug', 'wisuda-usm')
            ->assertJsonPath('data.0.url', config('app.url').'/usm-jaya-fm/berita/wisuda-usm')
            ->assertJsonPath('data.0.image_url', 'https://media.xlocal.id/wisuda.webp')
            ->assertJsonPath('data.0.category', ['name' => 'Kampus', 'slug' => 'kampus'])
            ->assertJsonPath('data.0.has_audio', false)
            ->assertJsonMissingPath('data.0.body');
        $this->assertNotEmpty($response->headers->get('ETag'));
        $this->assertStringNotContainsString('Draft only', (string) $response->getContent());
        $this->assertStringNotContainsString('Not yet', (string) $response->getContent());
    }

    public function test_station_can_be_addressed_by_id(): void
    {
        $station = $this->station();

        $this->getJson('/api/v1/stations/'.$station->id.'/news')->assertOk()->assertJsonPath('station.id', $station->id);
    }

    public function test_featured_posts_lead_page_one_and_leave_the_list(): void
    {
        $station = $this->station();
        $featured = NewsPost::factory()->published()->featured()->create(['station_id' => $station->id, 'published_at' => now()->subMinute()]);
        NewsPost::factory()->published()->count(16)->create(['station_id' => $station->id, 'published_at' => now()->subDay()]);

        $first = $this->getJson('/api/v1/stations/usm-jaya-fm/news')->assertOk();
        $first->assertJsonPath('featured.0.id', $featured->id)
            ->assertJsonPath('meta.total', 16)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonCount(15, 'data');
        $this->assertNotContains($featured->id, array_column($first->json('data'), 'id'));

        $this->getJson('/api/v1/stations/usm-jaya-fm/news?page=2')
            ->assertOk()
            ->assertJsonCount(0, 'featured')
            ->assertJsonCount(1, 'data');
    }

    public function test_category_filter_and_counts_skip_empty_and_uncategorized(): void
    {
        $station = $this->station();
        $news = NewsCategory::factory()->create(['station_id' => $station->id, 'name' => 'News', 'slug' => 'news']);
        $podcast = NewsCategory::factory()->create(['station_id' => $station->id, 'name' => 'Podcast', 'slug' => 'podcast']);
        $uncategorized = NewsCategory::factory()->create(['station_id' => $station->id, 'name' => 'Uncategorized', 'slug' => 'uncategorized']);
        NewsCategory::factory()->create(['station_id' => $station->id, 'name' => 'Kosong', 'slug' => 'kosong']);

        foreach (range(1, 2) as $i) {
            NewsPost::factory()->published()->create(['station_id' => $station->id])->categories()->attach([$news->id, $uncategorized->id]);
        }
        NewsPost::factory()->published()->create(['station_id' => $station->id, 'slug' => 'ep-1'])->categories()->attach($podcast);
        NewsPost::factory()->create(['station_id' => $station->id])->categories()->attach($podcast);

        $this->getJson('/api/v1/stations/usm-jaya-fm/news')
            ->assertOk()
            ->assertJsonPath('categories', [
                ['name' => 'News', 'slug' => 'news', 'count' => 2],
                ['name' => 'Podcast', 'slug' => 'podcast', 'count' => 1],
            ]);

        $this->getJson('/api/v1/stations/usm-jaya-fm/news?category=podcast')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.slug', 'ep-1');
    }

    public function test_search_matches_title(): void
    {
        $station = $this->station();
        NewsPost::factory()->published()->create(['station_id' => $station->id, 'title' => 'Konser kampus meriah']);
        NewsPost::factory()->published()->create(['station_id' => $station->id, 'title' => 'Banjir Semarang']);

        $this->getJson('/api/v1/stations/usm-jaya-fm/news?q=konser')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.title', 'Konser kampus meriah')
            ->assertJsonCount(0, 'featured');
    }

    public function test_article_returns_body_audio_taxonomy_and_related(): void
    {
        $station = $this->station();
        $podcast = NewsCategory::factory()->create(['station_id' => $station->id, 'name' => 'Podcast', 'slug' => 'podcast']);
        $tag = NewsTag::factory()->create(['station_id' => $station->id, 'name' => 'Konco Njagong', 'slug' => 'konco-njagong']);
        $post = NewsPost::factory()->published()->create([
            'station_id' => $station->id,
            'slug' => 'potong-potong-diecast',
            'body' => '<p>Dengarkan:</p><figure><audio controls src="https://anchor.fm/s/x/play/1.m4a?a=1&amp;b=2"></audio></figure>',
        ]);
        $post->categories()->attach($podcast);
        $post->tags()->attach($tag);
        $other = NewsPost::factory()->published()->create(['station_id' => $station->id]);
        $other->categories()->attach($podcast);

        $this->getJson('/api/v1/stations/usm-jaya-fm/news/potong-potong-diecast')
            ->assertOk()
            ->assertJsonPath('data.slug', 'potong-potong-diecast')
            ->assertJsonPath('data.has_audio', true)
            ->assertJsonPath('data.audio_url', 'https://anchor.fm/s/x/play/1.m4a?a=1&b=2')
            ->assertJsonPath('data.categories', [['name' => 'Podcast', 'slug' => 'podcast']])
            ->assertJsonPath('data.tags', [['name' => 'Konco Njagong', 'slug' => 'konco-njagong']])
            ->assertJsonPath('data.related.0.id', $other->id)
            ->assertJsonPath('data.body', $post->fresh()->body);
    }

    public function test_article_of_a_draft_or_other_station_is_not_found(): void
    {
        $station = $this->station();
        $draft = NewsPost::factory()->create(['station_id' => $station->id]);
        $foreign = NewsPost::factory()->published()->create(['station_id' => $this->createStation()->id]);

        $this->getJson('/api/v1/stations/usm-jaya-fm/news/'.$draft->slug)->assertNotFound();
        $this->getJson('/api/v1/stations/usm-jaya-fm/news/'.$foreign->slug)->assertNotFound();
    }

    public function test_app_reads_are_counted_once_per_client_window(): void
    {
        $station = $this->station();
        $post = NewsPost::factory()->published()->create(['station_id' => $station->id]);
        $url = '/api/v1/stations/usm-jaya-fm/news/'.$post->slug;

        $this->withHeader('User-Agent', self::APP_UA)->getJson($url)->assertOk();
        $this->withHeader('User-Agent', self::APP_UA)->getJson($url)->assertOk();
        $this->assertSame(1, $post->refresh()->view_count);

        $this->withHeader('User-Agent', self::APP_UA)->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])->getJson($url)->assertOk();
        $this->assertSame(2, $post->refresh()->view_count);

        $this->withHeader('User-Agent', 'curl/8.0')->getJson($url)->assertOk();
        $this->assertSame(2, $post->refresh()->view_count);
    }

    public function test_newsroom_disabled_or_pro_lapsed_is_not_found(): void
    {
        $this->createStation(['slug' => 'off-air'], newsroomEnabled: false);
        $this->createStation(['slug' => 'free-plan'], premium: false);
        $lapsed = $this->createStation(['slug' => 'lapsed']);
        RadioStationPromotion::query()->where('station_id', $lapsed->id)->update(['ends_at' => now()->subDay()]);
        $hidden = $this->createStation(['slug' => 'private-one']);
        $hidden->update(['visibility' => 'private']);

        $this->getJson('/api/v1/stations/off-air/news')->assertNotFound();
        $this->getJson('/api/v1/stations/free-plan/news')->assertNotFound();
        $this->getJson('/api/v1/stations/lapsed/news')->assertNotFound();
        $this->getJson('/api/v1/stations/private-one/news')->assertNotFound();
        $this->getJson('/api/v1/stations/missing/news')->assertNotFound();
    }

    public function test_cached_listing_refreshes_when_a_post_is_published(): void
    {
        $station = $this->station();
        $this->getJson('/api/v1/stations/usm-jaya-fm/news')->assertJsonPath('meta.total', 0);

        NewsPost::factory()->published()->create(['station_id' => $station->id]);

        $this->getJson('/api/v1/stations/usm-jaya-fm/news')->assertJsonPath('meta.total', 1);
    }

    public function test_audio_url_ignores_non_http_sources(): void
    {
        $this->assertNull(NewsApiPresenter::audioUrl('<audio src="javascript:alert(1)"></audio>'));
        $this->assertNull(NewsApiPresenter::audioUrl('<p>No audio</p>'));
        $this->assertSame(
            'https://cdn.example.com/a.mp3',
            NewsApiPresenter::audioUrl('<audio controls><source src="https://cdn.example.com/a.mp3" type="audio/mpeg"></audio>'),
        );
    }

    public function test_out_of_range_pages_and_unknown_categories_are_not_cached(): void
    {
        $station = $this->station();

        $this->getJson('/api/v1/stations/usm-jaya-fm/news?page=999')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/stations/usm-jaya-fm/news?category=no-such-category')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/stations/usm-jaya-fm/news')->assertOk();

        $cached = collect(['999:'.md5(''), '1:'.md5('no-such-category'), '1:'.md5('')])
            ->map(fn (string $suffix): bool => Cache::has('news:api:index:'.$station->id.':'.NewsCacheVersion::for($station->id).':'.$suffix))
            ->all();

        $this->assertSame([false, false, true], $cached);
    }

    public function test_search_treats_like_wildcards_literally(): void
    {
        $station = $this->station();
        NewsPost::factory()->published()->create(['station_id' => $station->id, 'title' => 'Diskon 50% hari ini']);
        NewsPost::factory()->published()->create(['station_id' => $station->id, 'title' => 'Diskon 500 rupiah']);

        $this->getJson('/api/v1/stations/usm-jaya-fm/news?q='.urlencode('50%'))
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.title', 'Diskon 50% hari ini');

        $this->getJson('/api/v1/stations/usm-jaya-fm/news?q=_')->assertOk()->assertJsonPath('meta.total', 0);
    }

    public function test_app_reads_with_an_install_id_are_counted_per_install(): void
    {
        $station = $this->station();
        $post = NewsPost::factory()->published()->create(['station_id' => $station->id]);
        $url = '/api/v1/stations/usm-jaya-fm/news/'.$post->slug;

        $read = fn (string $installId) => $this->withHeaders(['User-Agent' => self::APP_UA, 'X-Install-Id' => $installId])->getJson($url)->assertOk();

        $read('install-aaaa-1111');
        $read('install-aaaa-1111');
        $read('install-bbbb-2222');

        $this->assertSame(2, $post->refresh()->view_count);
    }

    public function test_article_responses_are_private_so_shared_caches_do_not_skip_view_counts(): void
    {
        $station = $this->station();
        $post = NewsPost::factory()->published()->create(['station_id' => $station->id]);

        $cacheControl = (string) $this->getJson('/api/v1/stations/usm-jaya-fm/news/'.$post->slug)->headers->get('Cache-Control');

        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringContainsString('public', (string) $this->getJson('/api/v1/stations/usm-jaya-fm/news')->headers->get('Cache-Control'));
    }

    public function test_cached_listing_refreshes_when_the_station_is_renamed(): void
    {
        $station = $this->station();
        $this->getJson('/api/v1/stations/usm-jaya-fm/news')->assertOk();

        $station->update(['name' => 'USM Jaya Baru']);

        $this->getJson('/api/v1/stations/usm-jaya-fm/news')->assertJsonPath('station.name', 'USM Jaya Baru');
    }

    public function test_numeric_looking_slugs_are_not_cast_to_ids(): void
    {
        $station = $this->station();

        $this->getJson('/api/v1/stations/'.$station->id.'e0/news')->assertNotFound();
    }
}
