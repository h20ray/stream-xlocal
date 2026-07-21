<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Radio\Models\RadioStation;
use Tests\TestCase;

class PwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifest_returns_global_settings(): void
    {
        Setting::set('site_title', 'My Custom Radio Platform');

        $response = $this->get('/manifest.json');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/manifest+json');

        $json = $response->json();
        $this->assertEquals('My Custom Radio Platform', $json['name']);
        $this->assertEquals('/', $json['start_url']);
        $this->assertCount(3, $json['icons']);
    }

    public function test_manifest_returns_station_settings_if_premium(): void
    {
        $station = RadioStation::create([
            'provider' => 'azuracast',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://example.com/stream.mp3',
            'name' => 'Premium Station FM',
            'slug' => 'premium-station-fm',
        ]);

        $station->promotions()->create([
            'type' => 'premium',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDay(),
        ]);

        $station->primary_color = '#123456';
        $station->secondary_color = '#654321';
        $station->logo_url = 'https://example.com/logo.png';
        $station->save();

        $response = $this->get('/manifest.json?station_id='.$station->id);

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/manifest+json');

        $json = $response->json();
        $this->assertEquals('Premium Station FM', $json['name']);
        $this->assertEquals('#123456', $json['theme_color']);
        $this->assertEquals('#654321', $json['background_color']);
        $this->assertStringContainsString('premium-station-fm', $json['start_url']);
        $this->assertEquals('https://example.com/logo.png', $json['icons'][0]['src']);
    }

    public function test_manifest_ignores_non_premium_station(): void
    {
        $station = RadioStation::create([
            'provider' => 'azuracast',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://example.com/stream.mp3',
            'slug' => 'free-station-fm',
            'name' => 'Free Station FM',
        ]);

        Setting::set('site_title', 'Global Platform');

        $response = $this->get('/manifest.json?station_id='.$station->id);

        $response->assertStatus(200);
        $json = $response->json();
        $this->assertEquals('Global Platform', $json['name']); // fell back to global
    }

    public function test_icon_generation_renders_png(): void
    {
        // Test standard icon endpoint
        $response = $this->get('/pwa-icon-192.png');
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'image/png');

        // Test maskable icon endpoint
        $response = $this->get('/pwa-maskable-icon-512.png');
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'image/png');
    }

    public function test_offline_page_renders_successfully(): void
    {
        $response = $this->get('/offline');

        $response->assertStatus(200);
        $response->assertSee('You are offline');
    }
}
