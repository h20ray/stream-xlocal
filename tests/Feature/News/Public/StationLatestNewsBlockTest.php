<?php

namespace Tests\Feature\News\Public;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\News\Models\NewsPost;
use Modules\News\Services\NewsroomSettings;
use Tests\Feature\News\Concerns\CreatesNewsroomStations;
use Tests\TestCase;

class StationLatestNewsBlockTest extends TestCase
{
    use CreatesNewsroomStations;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Cache::flush();
    }

    public function test_station_page_shows_latest_four_visible_posts(): void
    {
        $station = $this->createStation(['slug' => 'usmjaya']);
        $posts = NewsPost::factory()->published()->count(5)->sequence(
            fn ($sequence) => ['published_at' => now()->subHours($sequence->index + 1)],
        )->create(['station_id' => $station->id]);
        NewsPost::factory()->create(['station_id' => $station->id]);

        $this->get('/usmjaya')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('front/StationDetail')
                ->where('latestNews.index_url', '/usmjaya/berita')
                ->has('latestNews.posts', 4)
                ->where('latestNews.posts.0.id', $posts[0]->id)
                ->where('latestNews.posts.0.url', '/usmjaya/berita/'.$posts[0]->slug));
    }

    public function test_block_is_absent_when_newsroom_is_unavailable(): void
    {
        $station = $this->createStation(['slug' => 'usmjaya'], newsroomEnabled: false);
        NewsPost::factory()->published()->create(['station_id' => $station->id]);

        $this->get('/usmjaya')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('latestNews', null));

        $free = $this->createStation(['slug' => 'free-fm', 'country' => 'ID'], premium: false);
        NewsroomSettings::save($free, true);
        NewsPost::factory()->published()->create(['station_id' => $free->id]);

        $this->get('/radio/id/free-fm')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('latestNews', null));
    }

    public function test_block_is_empty_when_newsroom_has_no_public_posts(): void
    {
        $station = $this->createStation(['slug' => 'usmjaya']);
        NewsPost::factory()->scheduled()->create(['station_id' => $station->id]);

        $this->get('/usmjaya')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('latestNews.posts', 0));
    }
}
