<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\UserRole;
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
        $this->assertEquals('/', $json['id']);
        $this->assertEquals('/', $json['scope']);
        $this->assertEquals(['music', 'entertainment'], $json['categories']);
        $this->assertCount(5, $json['icons']);
    }

    public function test_manifest_returns_configured_pwa_settings(): void
    {
        Setting::set('pwa_name', 'Configured PWA Name');
        Setting::set('pwa_short_name', 'PWA Short');
        Setting::set('pwa_description', 'My custom PWA description');
        Setting::set('pwa_theme_color', '#ff0000');
        Setting::set('pwa_background_color', '#0000ff');
        Setting::set('pwa_display', 'fullscreen');
        Setting::set('pwa_orientation', 'portrait');

        $response = $this->get('/manifest.json');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/manifest+json');

        $json = $response->json();
        $this->assertEquals('Configured PWA Name', $json['name']);
        $this->assertEquals('PWA Short', $json['short_name']);
        $this->assertEquals('My custom PWA description', $json['description']);
        $this->assertEquals('#ff0000', $json['theme_color']);
        $this->assertEquals('#0000ff', $json['background_color']);
        $this->assertEquals('fullscreen', $json['display']);
        $this->assertEquals('portrait', $json['orientation']);
    }

    public function test_admin_can_update_pwa_settings(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::Admin->value,
        ]);

        $response = $this->actingAs($user)
            ->post('/admin/settings/pwa', [
                'pwa_name' => 'New App Name',
                'pwa_short_name' => 'Short Name',
                'pwa_description' => 'Test Desc',
                'pwa_theme_color' => '#ffffff',
                'pwa_background_color' => '#000000',
                'pwa_display' => 'minimal-ui',
                'pwa_orientation' => 'natural',
            ]);

        $response->assertRedirect('/admin/settings/pwa');
        $this->assertEquals('New App Name', Setting::get('pwa_name'));
        $this->assertEquals('Short Name', Setting::get('pwa_short_name'));
        $this->assertEquals('#ffffff', Setting::get('pwa_theme_color'));
        $this->assertEquals('minimal-ui', Setting::get('pwa_display'));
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
        $this->assertEquals($json['start_url'], $json['id']);
        $this->assertEquals($json['start_url'], $json['scope']);
        $this->assertEquals(['music', 'entertainment'], $json['categories']);
        $this->assertCount(5, $json['icons']);
        $this->assertEquals(route('pwa.station-icon', ['station' => $station->id, 'size' => 192]), $json['icons'][0]['src']);
        $this->assertEquals('192x192', $json['icons'][0]['sizes']);
        $this->assertEquals('any', $json['icons'][0]['purpose']);
        $this->assertEquals(route('pwa.station-icon-maskable', ['station' => $station->id, 'size' => 192]), $json['icons'][1]['src']);
        $this->assertEquals('maskable', $json['icons'][1]['purpose']);
        $this->assertEquals('https://example.com/logo.png', $json['icons'][4]['src']);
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

        // Test maskable icon endpoint (192 and 512)
        $response192 = $this->get('/pwa-maskable-icon-192.png');
        $response192->assertStatus(200);
        $response192->assertHeader('Content-Type', 'image/png');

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
