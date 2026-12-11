<?php

namespace Tests\Feature\News\Public;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\News\Models\NewsCategory;
use Modules\News\Models\NewsPost;
use Modules\News\Models\NewsTag;
use Modules\Radio\Models\RadioStation;
use Tests\Feature\News\Concerns\CreatesNewsroomStations;
use Tests\TestCase;

class NewsPublicRoutesTest extends TestCase
{
    use CreatesNewsroomStations;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Cache::flush();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function aliasedStation(string $alias = 'usmjaya', array $attributes = []): RadioStation
    {
        $station = $this->createStation(array_merge(['slug' => $alias.'-fm-semarang'], $attributes));
        $station->routeAlias()->create(['alias' => $alias, 'model_type' => $station->getMorphClass(), 'model_id' => $station->id]);

        return $station->fresh();
    }

    public function test_index_lists_visible_posts_with_featured_on_top(): void
    {
        $station = $this->aliasedStation();
        $featured = NewsPost::factory()->published()->featured()->create(['station_id' => $station->id, 'title' => 'Featured story']);
        $regular = NewsPost::factory()->published()->create(['station_id' => $station->id, 'title' => 'Regular story']);
        NewsPost::factory()->create(['station_id' => $station->id, 'title' => 'Draft story']);
        NewsPost::factory()->published()->create(['title' => 'Other station story']);

        $this->get('/usmjaya/berita')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('front/news/NewsIndex')
                ->where('station.name', $station->name)
                ->where('station.public_url', '/usmjaya')
                ->where('station.rss_url', '/usmjaya/berita/rss.xml')
                ->has('featured', 1)
                ->where('featured.0.id', $featured->id)
                ->has('posts.data', 1)
                ->where('posts.data.0.id', $regular->id)
                ->where('posts.data.0.url', '/usmjaya/berita/'.$regular->slug)
                ->where('posts.total', 1));
    }

    public function test_index_paginates_by_fifteen(): void
    {
        $station = $this->aliasedStation();
        NewsPost::factory()->published()->count(17)->create(['station_id' => $station->id]);

        $this->get('/usmjaya/berita')->assertInertia(fn (Assert $page) => $page
            ->has('posts.data', 15)
            ->where('posts.last_page', 2));

        $this->get('/usmjaya/berita?page=2')->assertInertia(fn (Assert $page) => $page
            ->has('posts.data', 2)
            ->has('featured', 0));
    }

    public function test_index_search(): void
    {
        $station = $this->aliasedStation();
        NewsPost::factory()->published()->create(['station_id' => $station->id, 'title' => 'Banjir di Semarang']);
        NewsPost::factory()->published()->featured()->create(['station_id' => $station->id, 'title' => 'Pemilu kota']);

        $response = $this->get('/usmjaya/berita?q=banjir');

        $response->assertInertia(fn (Assert $page) => $page
            ->where('search', 'banjir')
            ->has('featured', 0)
            ->has('posts.data', 1)
            ->where('posts.data.0.title', 'Banjir di Semarang'));
        $this->assertStringContainsString('noindex, follow', (string) $response->getContent());
    }

    public function test_article_page_renders_with_seo_and_related(): void
    {
        $station = $this->aliasedStation();
        $category = NewsCategory::factory()->create(['station_id' => $station->id, 'name' => 'Daerah', 'slug' => 'daerah']);
        $tag = NewsTag::factory()->create(['station_id' => $station->id, 'name' => 'Banjir', 'slug' => 'banjir']);
        $author = User::factory()->create(['name' => 'Siti Reporter']);
        $post = NewsPost::factory()->published()->create([
            'station_id' => $station->id,
            'author_id' => $author->id,
            'title' => 'Air naik di Kaligawe',
            'slug' => 'air-naik-di-kaligawe',
            'featured_image_url' => 'https://media.xlocal.id/usmjaya/uploads/banjir.jpg',
            'published_at' => '2026-12-10 14:05:00',
        ]);
        $post->categories()->attach($category);
        $post->tags()->attach($tag);
        $related = NewsPost::factory()->published()->create(['station_id' => $station->id]);
        $related->categories()->attach($category);
        NewsPost::factory()->published()->create(['station_id' => $station->id]);

        $response = $this->get('/usmjaya/berita/air-naik-di-kaligawe');

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('front/news/NewsArticle')
            ->where('post.title', 'Air naik di Kaligawe')
            ->where('post.author', 'Siti Reporter')
            ->where('post.published_at', '2026-12-10T14:05:00+07:00')
            ->where('post.published_at_label', '10 Desember 2026, 14.05 WIB')
            ->where('post.categories.0.url', '/usmjaya/berita/kategori/daerah')
            ->where('post.tags.0.url', '/usmjaya/berita/tag/banjir')
            ->has('related', 1)
            ->where('related.0.id', $related->id));

        $html = (string) $response->getContent();
        $this->assertStringContainsString('"@type":"NewsArticle"', $html);
        $this->assertStringContainsString('"datePublished":"2026-12-10T14:05:00+07:00"', $html);
        $this->assertStringContainsString('<meta property="og:type" content="article">', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.config('app.url').'/usmjaya/berita/air-naik-di-kaligawe">', $html);
        $this->assertStringContainsString('og:image" content="https://media.xlocal.id/usmjaya/uploads/banjir.jpg"', $html);
    }

    public function test_hidden_posts_return_404(): void
    {
        $station = $this->aliasedStation();
        $draft = NewsPost::factory()->create(['station_id' => $station->id]);
        $pending = NewsPost::factory()->pending()->create(['station_id' => $station->id]);
        $scheduled = NewsPost::factory()->scheduled()->create(['station_id' => $station->id]);
        $futurePublished = NewsPost::factory()->published()->create(['station_id' => $station->id, 'published_at' => now()->addHour()]);
        $trashed = NewsPost::factory()->trashed()->create(['station_id' => $station->id, 'published_at' => now()->subDay()]);
        $otherStation = NewsPost::factory()->published()->create();

        foreach ([$draft, $pending, $scheduled, $futurePublished, $trashed, $otherStation] as $post) {
            $this->get('/usmjaya/berita/'.$post->slug)->assertNotFound();
        }
    }

    public function test_newsroom_unavailable_returns_404(): void
    {
        $free = $this->createStation(['slug' => 'free-fm'], premium: false);
        $quiet = $this->createStation(['slug' => 'quiet-fm'], newsroomEnabled: false);
        $kabar = $this->createStation(['slug' => 'kabar-fm'], newsPath: 'kabar');

        foreach ([$free, $quiet] as $station) {
            $post = NewsPost::factory()->published()->create(['station_id' => $station->id]);
            $this->get('/'.$station->slug.'/berita')->assertNotFound();
            $this->get('/'.$station->slug.'/berita/'.$post->slug)->assertNotFound();
            $this->get('/'.$station->slug.'/berita/rss.xml')->assertNotFound();
        }

        $this->get('/kabar-fm/berita')->assertNotFound();
        $this->get('/kabar-fm/kabar')->assertOk();
        $this->get('/kabar-fm/kabar/rss.xml')->assertOk();
    }

    public function test_category_and_tag_listings(): void
    {
        $station = $this->aliasedStation();
        $category = NewsCategory::factory()->create(['station_id' => $station->id, 'name' => 'Olahraga', 'slug' => 'olahraga']);
        $tag = NewsTag::factory()->create(['station_id' => $station->id, 'name' => 'PSIS', 'slug' => 'psis']);
        $inBoth = NewsPost::factory()->published()->create(['station_id' => $station->id]);
        $inBoth->categories()->attach($category);
        $inBoth->tags()->attach($tag);
        $draft = NewsPost::factory()->create(['station_id' => $station->id]);
        $draft->categories()->attach($category);
        NewsPost::factory()->published()->create(['station_id' => $station->id]);

        $this->get('/usmjaya/berita/kategori/olahraga')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('front/news/NewsTaxonomy')
                ->where('taxonomy.type', 'category')
                ->where('taxonomy.name', 'Olahraga')
                ->has('posts.data', 1)
                ->where('posts.data.0.id', $inBoth->id));

        $this->get('/usmjaya/berita/tag/psis')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('taxonomy.type', 'tag')
                ->has('posts.data', 1));

        $this->get('/usmjaya/berita/kategori/nope')->assertNotFound();
        $this->get('/usmjaya/berita/tag/nope')->assertNotFound();

        // Another station's category with the same slug is not reachable here.
        $other = $this->createStation(['slug' => 'other-fm']);
        NewsCategory::factory()->create(['station_id' => $other->id, 'slug' => 'politik']);
        $this->get('/usmjaya/berita/kategori/politik')->assertNotFound();
    }

    public function test_non_canonical_alias_redirects_to_canonical(): void
    {
        $station = $this->aliasedStation('usmjaya', ['custom_slug' => 'usm']);
        $post = NewsPost::factory()->published()->create(['station_id' => $station->id, 'slug' => 'kabar-pagi']);

        $this->get('/usmjaya/berita/kabar-pagi')->assertOk();
        $this->get('/usm/berita/kabar-pagi')->assertRedirect('/usmjaya/berita/kabar-pagi')->assertStatus(301);
        $this->get('/usmjaya-fm-semarang/berita?q=x')->assertRedirect('/usmjaya/berita?q=x');
        $this->assertSame('/usmjaya/berita/'.$post->slug, route('news.show', ['newsroomStation' => 'usmjaya', 'newsPath' => 'berita', 'slug' => $post->slug], false));
    }

    public function test_custom_slug_is_canonical_without_route_alias(): void
    {
        $station = $this->createStation(['slug' => 'jaya-fm-long', 'custom_slug' => 'jaya']);
        NewsPost::factory()->published()->create(['station_id' => $station->id]);

        $this->get('/jaya/berita')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('station.news_url', '/jaya/berita'));
        $this->get('/jaya-fm-long/berita')->assertRedirect('/jaya/berita');
    }

    public function test_existing_routes_and_alias_fallback_still_work(): void
    {
        $station = $this->aliasedStation();

        $this->get('/usmjaya')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('front/StationDetail'));
        $this->get('/radio/id/'.$station->slug)->assertOk();
        $this->get('/sitemap.xml')->assertOk();
        $this->get('/robots.txt')->assertOk();
        $this->get('/discover')->assertOk();
        $this->get('/does-not-exist')->assertNotFound();
    }
}
