<?php

namespace Tests\Feature\Radio;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Modules\Radio\Events\StationCreated;
use Modules\Radio\Events\StationDeleted;
use Modules\Radio\Events\StationUpdated;
use Modules\Radio\Models\RadioCategory;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Services\StationService;
use Tests\TestCase;

class StationManagementTest extends TestCase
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

    public function test_admin_can_view_stations(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.radio.stations.index'));
        $response->assertStatus(200);
    }

    public function test_admin_can_view_create_station_page(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.radio.stations.create'));
        $response->assertStatus(200);
    }

    public function test_can_create_station(): void
    {
        Event::fake();
        Storage::fake('public');

        $category = RadioCategory::create(['name' => 'Rock', 'slug' => 'rock']);

        $logo = UploadedFile::fake()->image('logo.png', 100, 100);
        $banner = UploadedFile::fake()->image('banner.png', 1600, 900);

        $data = [
            'provider' => 'azuracast',
            'name' => 'Awesome Radio',
            'frequency' => '102.4 FM',
            'category_id' => $category->id,
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
            'api_base_url' => 'https://demo.azuracast.com',
            'station_identifier' => 'test_station',
            'mount_name' => '/radio.mp3',
            'codec' => 'mp3',
            'bitrate' => 128,
            'logo' => $logo,
            'banner' => $banner,
            'supports_metadata' => true,
            'supports_history' => true,
            'supports_listeners' => true,
            'supports_artwork' => true,
            'supports_requests' => false,
        ];

        $response = $this->actingAs($this->admin)->post(route('admin.radio.stations.store'), $data);

        $response->assertRedirect(route('admin.radio.stations.index'));

        $this->assertDatabaseHas('radio_stations', [
            'name' => 'Awesome Radio',
            'frequency' => '102.4 FM',
            'slug' => 'awesome-radio',
        ]);

        $station = RadioStation::where('slug', 'awesome-radio')->first();
        $this->assertNotNull($station->logo_url);
        $this->assertNotNull($station->banner_url);

        Event::assertDispatched(StationCreated::class);
    }

    public function test_can_update_station(): void
    {
        Event::fake();

        $station = RadioStation::create([
            'provider' => 'azuracast',
            'name' => 'Awesome Radio',
            'frequency' => '102.4 FM',
            'slug' => 'awesome-radio',
            'status' => 'draft',
            'visibility' => 'private',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
        ]);

        $response = $this->actingAs($this->admin)->put(route('admin.radio.stations.update', ['id' => $station->id]), [
            'provider' => 'azuracast',
            'name' => 'Awesome Radio Updated',
            'frequency' => '105.9 FM',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('radio_stations', [
            'id' => $station->id,
            'name' => 'Awesome Radio Updated',
            'frequency' => '105.9 FM',
            'status' => 'published',
            'visibility' => 'public',
        ]);

        Event::assertDispatched(StationUpdated::class);
    }

    public function test_can_create_and_update_station_with_city_and_promotions_with_dates(): void
    {
        $category = RadioCategory::create(['name' => 'Jazz', 'slug' => 'jazz', 'type' => 'category']);

        $data = [
            'provider' => 'azuracast',
            'name' => 'Jakarta Jazz Radio',
            'country' => 'Indonesia',
            'city' => 'Jakarta',
            'category_id' => $category->id,
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
            'is_premium' => true,
            'premium_starts_at' => now()->toIso8601String(),
            'premium_ends_at' => now()->addDays(30)->toIso8601String(),
            'is_verified' => true,
            'verified_starts_at' => now()->toIso8601String(),
            'verified_ends_at' => now()->addDays(30)->toIso8601String(),
        ];

        $response = $this->actingAs($this->admin)->post(route('admin.radio.stations.store'), $data);
        $response->assertRedirect(route('admin.radio.stations.index'));

        $station = RadioStation::where('name', 'Jakarta Jazz Radio')->first();
        $this->assertNotNull($station);
        $this->assertEquals('Jakarta', $station->city);
        $this->assertTrue($station->isPremium());
        $this->assertTrue($station->isVerified());

        $this->assertDatabaseHas('radio_station_promotions', [
            'station_id' => $station->id,
            'type' => 'premium',
        ]);
        $this->assertDatabaseHas('radio_station_promotions', [
            'station_id' => $station->id,
            'type' => 'verified',
        ]);

        $updateData = array_merge($data, [
            'name' => 'Jakarta Jazz Radio Updated',
            'premium_starts_at' => now()->subDays(10)->toIso8601String(),
            'premium_ends_at' => now()->subDay()->toIso8601String(),
            'verified_starts_at' => now()->subDays(10)->toIso8601String(),
            'verified_ends_at' => now()->subDay()->toIso8601String(),
        ]);

        $this->actingAs($this->admin)->put(route('admin.radio.stations.update', ['id' => $station->id]), $updateData);

        $station->refresh();
        $station->unsetRelations();
        $this->assertFalse($station->isPremium());
        $this->assertFalse($station->isVerified());
    }

    public function test_turning_off_premium_clears_title_effect_settings(): void
    {
        $station = RadioStation::create([
            'provider' => 'azuracast',
            'name' => 'Prambors FM',
            'slug' => 'prambors-fm',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
            'settings_json' => [
                'title_effect' => 'aurora',
                'title_effect_trigger' => 'always',
            ],
        ]);

        $station->promotions()->create([
            'type' => 'premium',
            'starts_at' => now()->startOfDay(),
            'ends_at' => now()->addDays(7)->endOfDay(),
        ]);

        $response = $this->actingAs($this->admin)->put(route('admin.radio.stations.update', ['id' => $station->id]), [
            'provider' => 'azuracast',
            'name' => 'Prambors FM',
            'slug' => 'prambors-fm',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
            'is_premium' => false,
            'settings_json' => [
                'title_effect' => 'aurora',
                'title_effect_trigger' => 'always',
            ],
        ]);

        $response->assertRedirect();
        $station->refresh();

        $this->assertFalse($station->isPremium());
        $this->assertArrayNotHasKey('title_effect', $station->settings_json);
        $this->assertArrayNotHasKey('title_effect_trigger', $station->settings_json);
    }

    public function test_can_delete_station(): void
    {
        Event::fake();

        $station = RadioStation::create([
            'provider' => 'azuracast',
            'name' => 'Awesome Radio',
            'slug' => 'awesome-radio',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
        ]);

        $response = $this->actingAs($this->admin)->delete(route('admin.radio.stations.destroy', ['id' => $station->id]));

        $response->assertRedirect();

        $this->assertSoftDeleted('radio_stations', [
            'id' => $station->id,
        ]);

        Event::assertDispatched(StationDeleted::class);
    }

    public function test_admin_can_quick_update_station(): void
    {
        $station = RadioStation::create([
            'provider' => 'azuracast',
            'name' => 'Old Station Name',
            'slug' => 'old-station-name',
            'status' => 'draft',
            'visibility' => 'private',
            'stream_url' => 'https://example.com/stream',
        ]);

        $response = $this->actingAs($this->admin)->put(route('admin.radio.stations.quick-update', $station->id), [
            'name' => 'Updated Station Name',
            'category_id' => '',
            'status' => 'published',
            'visibility' => 'public',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('radio_stations', [
            'id' => $station->id,
            'name' => 'Updated Station Name',
            'status' => 'published',
            'visibility' => 'public',
        ]);
    }

    public function test_admin_can_update_station_with_empty_strings_and_preserve_taxonomies(): void
    {
        $station = RadioStation::create([
            'provider' => 'azuracast',
            'name' => 'Initial Station',
            'slug' => 'initial-station',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://example.com/stream',
            'genre' => 'Pop Rock',
        ]);

        $response = $this->actingAs($this->admin)->put(route('admin.radio.stations.update', $station->id), [
            'provider' => 'azuracast',
            'name' => 'Renamed Station',
            'category_id' => '',
            'bitrate' => '',
            'custom_slug' => '',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://example.com/stream',
            'supports_metadata' => true,
            'supports_history' => true,
            'supports_listeners' => true,
            'supports_artwork' => true,
            'supports_requests' => false,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('radio_stations', [
            'id' => $station->id,
            'name' => 'Renamed Station',
            'category_id' => null,
        ]);
    }

    public function test_station_crud_writes_audit_logs(): void
    {
        $this->actingAs($this->admin);

        $station = app(StationService::class)->create([
            'name' => 'Audit Station',
            'slug' => 'audit-station',
            'provider' => 'manual',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
        ]);

        $this->assertDatabaseHas('radio_audit_logs', [
            'action' => 'station.created',
            'auditable_id' => $station->id,
            'user_id' => $this->admin->id,
        ]);

        app(StationService::class)->update($station, [
            'name' => 'Audit Station Updated',
        ]);

        $this->assertDatabaseHas('radio_audit_logs', [
            'action' => 'station.updated',
            'auditable_id' => $station->id,
        ]);

        app(StationService::class)->delete($station);

        $this->assertDatabaseHas('radio_audit_logs', [
            'action' => 'station.deleted',
            'user_id' => $this->admin->id,
        ]);
    }

    public function test_station_updates_write_revisions(): void
    {
        $this->actingAs($this->admin);

        $station = app(StationService::class)->create([
            'name' => 'Revision Station',
            'slug' => 'revision-station',
            'provider' => 'manual',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
        ]);

        $this->assertDatabaseHas('radio_station_revisions', [
            'station_id' => $station->id,
            'version' => 1,
            'name' => 'Revision Station',
        ]);

        app(StationService::class)->update($station, [
            'name' => 'Revision Station New Name',
        ]);

        $this->assertDatabaseHas('radio_station_revisions', [
            'station_id' => $station->id,
            'version' => 2,
            'name' => 'Revision Station New Name',
        ]);
    }

    public function test_title_effect_validation_rejects_invalid_and_accepts_curated_effects(): void
    {
        $station = RadioStation::create([
            'provider' => 'azuracast',
            'name' => 'Effect Test FM',
            'slug' => 'effect-test-fm',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
        ]);

        $station->promotions()->create([
            'type' => 'premium',
            'starts_at' => now()->startOfDay(),
            'ends_at' => now()->addDays(7)->endOfDay(),
        ]);

        $invalidResponse = $this->actingAs($this->admin)->put(route('admin.radio.stations.update', $station->id), [
            'provider' => 'azuracast',
            'name' => 'Effect Test FM',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
            'is_premium' => true,
            'settings_json' => [
                'title_effect' => 'retired_unknown_fx',
                'title_effect_trigger' => 'always',
            ],
        ]);

        $invalidResponse->assertSessionHasErrors('settings_json.title_effect');

        $validResponse = $this->actingAs($this->admin)->put(route('admin.radio.stations.update', $station->id), [
            'provider' => 'azuracast',
            'name' => 'Effect Test FM',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
            'is_premium' => true,
            'settings_json' => [
                'title_effect' => 'hologram',
                'title_effect_trigger' => 'always',
            ],
        ]);

        $validResponse->assertRedirect();
        $station->refresh();
        $this->assertSame('hologram', $station->settings_json['title_effect'] ?? null);
    }
}
