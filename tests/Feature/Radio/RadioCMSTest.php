<?php

namespace Tests\Feature\Radio;

use App\Models\Setting;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Modules\Radio\Events\StationCreated;
use Modules\Radio\Events\StationDeleted;
use Modules\Radio\Events\StationUpdated;
use Modules\Radio\Models\RadioCategory;
use Modules\Radio\Models\RadioMetadataCache;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Models\RadioStationHealthLog;
use Modules\Radio\Services\DiscoveryService;
use Modules\Radio\Services\HealthService;
use Modules\Radio\Services\MetadataService;
use Tests\TestCase;

class RadioCMSTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        // Create admin user for auth
        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);
    }

    public function test_admin_can_view_stations(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.radio.stations.index'));
        $response->assertStatus(200);
    }

    public function test_can_create_station(): void
    {
        Event::fake();
        Storage::fake('public');

        $category = RadioCategory::create(['name' => 'Rock', 'slug' => 'rock']);

        $logo = UploadedFile::fake()->image('logo.png', 100, 100); // 1:1 ratio
        $banner = UploadedFile::fake()->image('banner.png', 1600, 900); // 16:9 ratio

        $data = [
            'provider' => 'azuracast',
            'name' => 'Awesome Radio',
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
            'slug' => 'awesome-radio',
            'status' => 'draft',
            'visibility' => 'private',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
        ]);

        $response = $this->actingAs($this->admin)->put(route('admin.radio.stations.update', ['id' => $station->id]), [
            'provider' => 'azuracast',
            'name' => 'Awesome Radio Updated',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('radio_stations', [
            'id' => $station->id,
            'name' => 'Awesome Radio Updated',
            'status' => 'published',
        ]);

        Event::assertDispatched(StationUpdated::class);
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

    public function test_discovery_service_resolves_endpoints(): void
    {
        Http::fake([
            'https://demo.azuracast.com/api/nowplaying*' => Http::response([
                [
                    'station' => [
                        'id' => 1,
                        'name' => 'Test AzuraStation',
                        'shortcode' => 'test_azurastation',
                        'listen_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
                        'mounts' => [
                            [
                                'name' => '/radio.mp3',
                                'format' => 'mp3',
                                'bitrate' => 128,
                                'is_default' => true,
                            ],
                        ],
                    ],
                    'listeners' => [
                        'total' => 12,
                    ],
                    'now_playing' => [
                        'song' => [
                            'title' => 'Sample Track',
                            'artist' => 'Sample Artist',
                            'art' => 'https://demo.azuracast.com/art.jpg',
                        ],
                    ],
                ],
            ], 200),
        ]);

        $service = app(DiscoveryService::class);
        $result = $service->discover('https://demo.azuracast.com/radio/8010/radio.mp3');

        $this->assertEquals('https://demo.azuracast.com', $result->apiBaseUrl);
        $this->assertEquals('test_azurastation', $result->stationIdentifier);
        $this->assertEquals('/radio.mp3', $result->mountName);
    }

    public function test_health_service_probes_connections(): void
    {
        Http::fake([
            'https://demo.azuracast.com/api/nowplaying/test_station' => Http::response([
                'station' => ['name' => 'Test Station'],
            ], 200),
            'https://demo.azuracast.com/radio/8010/radio.mp3' => Http::response('stream data', 200),
        ]);

        $station = RadioStation::create([
            'provider' => 'azuracast',
            'name' => 'Test',
            'slug' => 'test',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
            'api_base_url' => 'https://demo.azuracast.com',
            'station_identifier' => 'test_station',
        ]);

        $service = app(HealthService::class);
        $log = $service->check($station);

        $this->assertInstanceOf(RadioStationHealthLog::class, $log);
        $this->assertTrue($log->is_stream_up);
        $this->assertTrue($log->is_api_up);
        $this->assertEquals(100, $log->health_score);
    }

    public function test_metadata_service_synchronizes_cache(): void
    {
        Http::fake([
            'https://demo.azuracast.com/api/nowplaying/test_station' => Http::response([
                'now_playing' => [
                    'song' => [
                        'title' => 'Singing Song',
                        'artist' => 'Super Singer',
                        'art' => 'https://demo.azuracast.com/sing.jpg',
                    ],
                ],
                'listeners' => [
                    'total' => 42,
                ],
                'song_history' => [
                    [
                        'song' => ['title' => 'Old Song', 'artist' => 'Old Singer'],
                        'played_at' => time() - 300,
                    ],
                ],
            ], 200),
        ]);

        $station = RadioStation::create([
            'provider' => 'azuracast',
            'name' => 'Test',
            'slug' => 'test',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
            'api_base_url' => 'https://demo.azuracast.com',
            'station_identifier' => 'test_station',
        ]);

        $service = app(MetadataService::class);
        $cache = $service->sync($station);

        $this->assertInstanceOf(RadioMetadataCache::class, $cache);
        $this->assertEquals('Singing Song', $cache->title);
        $this->assertEquals('Super Singer', $cache->artist);
        $this->assertEquals(42, $cache->listeners);

        $fastCache = Cache::get("radio:{$station->id}:metadata");
        $this->assertEquals('Singing Song', $fastCache['song']);
        $this->assertEquals('Super Singer', $fastCache['artist']);
    }

    public function test_can_update_settings(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.radio.settings.update'), [
            'radio_cache_ttl' => 10,
            'radio_health_interval' => 120,
            'radio_metadata_interval' => 15,
            'radio_request_timeout' => 8,
            'radio_retry_count' => 3,
        ]);

        $response->assertRedirect();

        $this->assertEquals(10, Setting::get('radio_cache_ttl'));
        $this->assertEquals(120, Setting::get('radio_health_interval'));
    }

    public function test_editor_can_view_stations(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor]);

        $response = $this->actingAs($editor)->get(route('admin.radio.stations.index'));

        $response->assertStatus(200);
    }

    public function test_editor_can_create_station(): void
    {
        Event::fake();
        Storage::fake('public');

        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $category = RadioCategory::create(['name' => 'Rock', 'slug' => 'rock']);

        $response = $this->actingAs($editor)->post(route('admin.radio.stations.store'), [
            'provider' => 'azuracast',
            'name' => 'Editor Station',
            'category_id' => $category->id,
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
            'supports_metadata' => true,
            'supports_history' => true,
            'supports_listeners' => true,
            'supports_artwork' => true,
            'supports_requests' => false,
        ]);

        $response->assertRedirect(route('admin.radio.stations.index'));
        $this->assertDatabaseHas('radio_stations', ['name' => 'Editor Station']);
    }

    public function test_editor_can_update_station(): void
    {
        Event::fake();

        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $station = RadioStation::create([
            'provider' => 'azuracast',
            'name' => 'Editor Test Station',
            'slug' => 'editor-test-station',
            'status' => 'draft',
            'visibility' => 'private',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
        ]);

        $response = $this->actingAs($editor)->put(route('admin.radio.stations.update', ['id' => $station->id]), [
            'provider' => 'azuracast',
            'name' => 'Editor Updated Station',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('radio_stations', ['id' => $station->id, 'name' => 'Editor Updated Station']);
    }

    public function test_editor_cannot_delete_station(): void
    {
        Event::fake();

        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $station = RadioStation::create([
            'provider' => 'azuracast',
            'name' => 'Editor Delete Test',
            'slug' => 'editor-delete-test',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
        ]);

        $response = $this->actingAs($editor)->delete(route('admin.radio.stations.destroy', ['id' => $station->id]));

        $response->assertForbidden();
        $this->assertNotSoftDeleted('radio_stations', ['id' => $station->id]);
    }

    public function test_editor_cannot_delete_category(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $category = RadioCategory::create(['name' => 'Pop', 'slug' => 'pop']);

        $response = $this->actingAs($editor)->delete(route('admin.radio.categories.destroy', ['id' => $category->id]));

        $response->assertForbidden();
        $this->assertDatabaseHas('radio_categories', ['id' => $category->id]);
    }

    public function test_user_role_cannot_view_stations(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $response = $this->actingAs($user)->get(route('admin.radio.stations.index'));

        $response->assertForbidden();
    }
}
