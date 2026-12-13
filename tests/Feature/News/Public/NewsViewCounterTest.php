<?php

namespace Tests\Feature\News\Public;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Modules\News\Models\NewsPost;
use Modules\Radio\Models\RadioStation;
use Tests\Feature\News\Concerns\CreatesNewsroomStations;
use Tests\TestCase;

class NewsViewCounterTest extends TestCase
{
    use CreatesNewsroomStations;
    use RefreshDatabase;

    private const BROWSER = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Cache::flush();
    }

    private function aliasedStation(): RadioStation
    {
        $station = $this->createStation(['slug' => 'usmjaya-fm-semarang']);
        $station->routeAlias()->create(['alias' => 'usmjaya', 'model_type' => $station->getMorphClass(), 'model_id' => $station->id]);

        return $station->fresh();
    }

    public function test_a_reader_is_counted_once_per_session_without_touching_updated_at(): void
    {
        $station = $this->aliasedStation();
        $post = NewsPost::factory()->published()->create(['station_id' => $station->id]);
        $updatedAt = $post->updated_at?->toIso8601String();
        $this->travel(10)->minutes();

        $this->withHeader('User-Agent', self::BROWSER)->get('/usmjaya/berita/'.$post->slug)->assertOk();
        $this->withHeader('User-Agent', self::BROWSER)->get('/usmjaya/berita/'.$post->slug)->assertOk();

        $post->refresh();
        $this->assertSame(1, $post->view_count);
        $this->assertSame($updatedAt, $post->updated_at?->toIso8601String());
    }

    public function test_a_new_session_counts_again(): void
    {
        $station = $this->aliasedStation();
        $post = NewsPost::factory()->published()->create(['station_id' => $station->id]);

        $this->withHeader('User-Agent', self::BROWSER)->get('/usmjaya/berita/'.$post->slug)->assertOk();
        $this->flushSession();
        $this->withHeader('User-Agent', self::BROWSER)->get('/usmjaya/berita/'.$post->slug)->assertOk();

        $this->assertSame(2, $post->refresh()->view_count);
    }

    public function test_bots_and_requests_without_user_agent_are_not_counted(): void
    {
        $station = $this->aliasedStation();
        $post = NewsPost::factory()->published()->create(['station_id' => $station->id]);

        $this->withHeader('User-Agent', 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)')
            ->get('/usmjaya/berita/'.$post->slug)->assertOk();
        $this->withHeader('User-Agent', 'WhatsApp/2.23.20.0')
            ->get('/usmjaya/berita/'.$post->slug)->assertOk();
        $this->withHeader('User-Agent', '')
            ->get('/usmjaya/berita/'.$post->slug)->assertOk();

        $this->assertSame(0, $post->refresh()->view_count);
    }

    public function test_unpublished_posts_are_not_counted(): void
    {
        $station = $this->aliasedStation();
        $draft = NewsPost::factory()->create(['station_id' => $station->id]);

        $this->withHeader('User-Agent', self::BROWSER)->get('/usmjaya/berita/'.$draft->slug)->assertNotFound();

        $this->assertSame(0, $draft->refresh()->view_count);
    }
}
