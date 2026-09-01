<?php

namespace Tests\Feature\Radio;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Radio\Models\RadioSongHistory;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Models\RadioTrack;
use Tests\TestCase;

class RadioSettingsAndIntegrationsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);
    }

    public function test_can_update_settings(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.radio.settings.update'), [
            'radio_cache_ttl' => 10,
            'radio_health_interval' => 120,
            'radio_metadata_interval' => 15,
            'radio_request_timeout' => 8,
            'radio_retry_count' => 3,
            'radio_cs_whatsapp_number' => '+62 896-1529-7777',
        ]);

        $response->assertRedirect();

        $this->assertEquals(10, Setting::get('radio_cache_ttl'));
        $this->assertEquals(120, Setting::get('radio_health_interval'));
        $this->assertEquals('+62 896-1529-7777', Setting::get('radio_cs_whatsapp_number'));
    }

    public function test_cs_whatsapp_number_rejects_overlong_value(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.radio.settings.update'), [
            'radio_cache_ttl' => 10,
            'radio_health_interval' => 60,
            'radio_metadata_interval' => 5,
            'radio_request_timeout' => 5,
            'radio_retry_count' => 3,
            'radio_cs_whatsapp_number' => str_repeat('+62 896-1529-7777', 5),
        ]);

        $response->assertSessionHasErrors('radio_cs_whatsapp_number');
    }

    public function test_cs_whatsapp_number_defaults_from_config(): void
    {
        $this->actingAs($this->admin)->get(route('admin.radio.settings.edit'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('settings.radio_cs_whatsapp_number', config('radio.customer_support.whatsapp_number'))
            );
    }

    public function test_seo_dashboard_configuration_saves_meta_tags(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.radio.settings.update'), [
            'radio_cache_ttl' => 10,
            'radio_health_interval' => 30,
            'radio_metadata_interval' => 10,
            'radio_request_timeout' => 5,
            'radio_retry_count' => 3,
            'radio_seo_default_title' => 'New SEO Title',
            'radio_seo_default_description' => 'New SEO Description',
            'radio_seo_default_og_image' => 'https://example.com/seo.jpg',
            'radio_seo_meta_keywords' => 'jazz, rock, news',
        ]);

        $response->assertRedirect();
        $this->assertEquals('New SEO Title', Setting::get('radio_seo_default_title'));
        $this->assertEquals('New SEO Description', Setting::get('radio_seo_default_description'));
    }

    public function test_admin_can_view_and_update_integrations(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.radio.integrations'));
        $response->assertOk();

        $updateResponse = $this->actingAs($this->admin)->post(route('admin.radio.integrations.update'), [
            'provider_azuracast_enabled' => true,
            'provider_icecast_enabled' => true,
            'provider_shoutcast_enabled' => false,
            'provider_revma_enabled' => true,
            'provider_manual_enabled' => true,
            'provider_genius_enabled' => true,
            'genius_api_token' => 'test_genius_token',
            'provider_musixmatch_enabled' => false,
            'musixmatch_api_key' => '',
            'provider_chartlyrics_enabled' => true,
            'provider_xlocal_enabled' => true,
        ]);

        $updateResponse->assertRedirect();
        $this->assertEquals('true', Setting::get('provider_azuracast_enabled'));
        $this->assertEquals('false', Setting::get('provider_shoutcast_enabled'));
        $this->assertEquals('test_genius_token', Setting::get('genius_api_token'));
    }

    public function test_analytics_dashboard_renders_with_top_song_history(): void
    {
        $station = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Analytics Stats Station',
            'slug' => 'analytics-stats-station',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
        ]);

        RadioSongHistory::create([
            'station_id' => $station->id,
            'title' => 'Top Track',
            'artist' => 'Popular Artist',
            'played_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.radio.analytics'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->has('topSongs')
            ->has('topArtists')
            ->has('listenersTrend')
        );
    }

    public function test_analytics_falls_back_to_track_and_variant_genre(): void
    {
        $station = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Genre Analytics Station',
            'slug' => 'genre-analytics-station',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
        ]);

        // History entry without a genre, but linked to a canonical track with one.
        $track = RadioTrack::create([
            'canonical_title' => 'Effective Genre Song',
            'canonical_artist' => 'Effective Genre Artist',
            'slug' => 'effective-genre-song',
            'genre' => 'Jazz',
            'play_count' => 1,
        ]);

        RadioSongHistory::create([
            'station_id' => $station->id,
            'track_id' => $track->id,
            'title' => 'Effective Genre Song',
            'artist' => 'Effective Genre Artist',
            'content_type' => 'song',
            'genre' => null,
            'played_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.radio.analytics'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->has('topSongs', 1)
            ->where('topSongs.0.genre', 'Jazz')
            ->where('topSongs.0.title', 'Effective Genre Song')
            ->has('topGenres', 1)
            ->where('topGenres.0.genre', 'Jazz')
        );
    }

    public function test_admin_can_batch_upload_lyrics_files(): void
    {
        Setting::set('lyrics_plugin_enabled', 'true');
        Storage::fake('local');

        $file1 = UploadedFile::fake()->create('song1.lrc', 10, 'text/plain');
        $file2 = UploadedFile::fake()->create('song2.lrc', 15, 'text/plain');

        $response = $this->actingAs($this->admin)->post(route('admin.radio.plugins.lyrics.upload'), [
            'files' => [$file1, $file2],
            'overwrite' => 'true',
        ], ['Accept' => 'application/json']);

        $response->assertOk();
        $response->assertJson([
            'status' => 'success',
            'uploaded' => 2,
            'skipped' => 0,
            'failed' => 0,
        ]);

        Storage::disk('local')->assertExists('lyrics/lrc/song1.lrc');
        Storage::disk('local')->assertExists('lyrics/lrc/song2.lrc');
    }
}
