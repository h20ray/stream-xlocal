<?php

namespace Tests\Feature\Pwa;

use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Radio\Models\RadioStation;
use Tests\TestCase;

class PwaSecurityAndCachingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_pwa_icon_returns_cache_control_header(): void
    {
        $response = $this->get(route('pwa.icon', ['size' => 192]));

        $response->assertOk();
        $this->assertStringContainsString('max-age=86400', (string) $response->headers->get('Cache-Control'));
    }

    public function test_unpublished_station_icon_returns_404(): void
    {
        $station = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Draft Station',
            'slug' => 'draft-station',
            'status' => 'draft',
            'visibility' => 'private',
            'stream_url' => 'https://stream.example.com/draft.mp3',
        ]);

        $this->get(route('pwa.station-icon', ['station' => $station->id, 'size' => 192]))
            ->assertNotFound();
    }

    public function test_unpublished_station_does_not_leak_in_manifest(): void
    {
        $station = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Secret Draft Station',
            'slug' => 'secret-draft-station',
            'status' => 'draft',
            'visibility' => 'private',
            'stream_url' => 'https://stream.example.com/secret.mp3',
        ]);

        $response = $this->getJson(route('pwa.manifest', ['station_id' => $station->id]));

        $response->assertOk();
        $this->assertNotSame('Secret Draft Station', $response->json('name'));
    }

    public function test_pwa_settings_stores_icon_on_public_disk_and_normalizes_boolean(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this->actingAs($admin)
            ->post(route('admin.settings.pwa.update'), [
                'pwa_name' => 'xLocal App',
                'pwa_short_name' => 'xLocal',
                'pwa_description' => 'Live radio',
                'pwa_theme_color' => '#4f46e5',
                'pwa_background_color' => '#0f172a',
                'pwa_display' => 'standalone',
                'pwa_orientation' => 'any',
                'pwa_icon' => UploadedFile::fake()->image('icon.png', 192, 192),
                'remove_pwa_icon' => 'false',
            ]);

        $response->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.settings.pwa.edit'));

        Storage::disk('public')->assertExists('pwa_icon.png');
    }
}
