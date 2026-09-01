<?php

namespace Tests\Feature\Radio;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Radio\Models\RadioStation;
use Tests\TestCase;

class FrontRoutingTest extends TestCase
{
    use RefreshDatabase;

    public function test_discover_route_returns_200(): void
    {
        $response = $this->get('/discover');
        $response->assertOk();
    }

    public function test_radio_route_returns_200(): void
    {
        $response = $this->get('/radio');
        $response->assertOk();
    }

    public function test_stations_route_returns_200(): void
    {
        $response = $this->get('/stations');
        $response->assertOk();
    }

    public function test_home_route_returns_200_and_renders_blended_discovery(): void
    {
        $response = $this->get('/');
        $response->assertOk();
    }

    public function test_home_route_blends_promoted_and_general_stations(): void
    {
        // The demo-station seed migration runs on every fresh test DB; clear it
        // so the station universe below is fully self-contained and the blend
        // assertions don't depend on undocumented seeded data.
        RadioStation::query()->forceDelete();

        $promotedStation = RadioStation::create([
            'name' => 'Pro Station',
            'slug' => 'pro-station',
            'stream_url' => 'https://example.com/pro.mp3',
            'status' => 'published',
            'visibility' => 'public',
        ]);

        $promotedStation->promotions()->create([
            'type' => 'premium',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(10),
        ]);

        $generalStation = RadioStation::create([
            'name' => 'General Station',
            'slug' => 'general-station',
            'stream_url' => 'https://example.com/general.mp3',
            'status' => 'published',
            'visibility' => 'public',
        ]);

        $response = $this->get('/');
        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('front/Home')
            // 1 promoted + 1 general = 2 blended stations.
            ->has('stations', 2)
            ->has('featured', 1)
            ->where('featured.0.name', 'Pro Station')
            ->has('latest', 1)
            ->where('latest.0.name', 'General Station')
        );
    }
}
