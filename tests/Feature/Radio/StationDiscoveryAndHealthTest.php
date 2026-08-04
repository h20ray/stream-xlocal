<?php

namespace Tests\Feature\Radio;

use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Modules\Radio\Models\RadioMetadataCache;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Models\RadioStationHealthLog;
use Modules\Radio\Notifications\StationOfflineNotification;
use Modules\Radio\Services\DiscoveryService;
use Modules\Radio\Services\HealthService;
use Tests\TestCase;

class StationDiscoveryAndHealthTest extends TestCase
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

    public function test_health_check_logs_latency_and_response_code(): void
    {
        Notification::fake();

        $station = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Monitoring Test',
            'slug' => 'monitoring-test',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
        ]);

        Http::fake([
            'https://demo.azuracast.com/radio/8010/radio.mp3' => Http::response('OK', 200),
        ]);

        $service = app(HealthService::class);
        $log = $service->check($station);

        $this->assertNotNull($log->latency_ms);
        $this->assertEquals(200, $log->response_code);
    }

    public function test_health_check_dispatches_notification_on_status_change_warning_or_offline(): void
    {
        Notification::fake();

        $station = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Transition Alert Test',
            'slug' => 'transition-alert-test',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
            'health_status' => 'healthy',
        ]);

        Http::fake([
            'https://demo.azuracast.com/radio/8010/radio.mp3' => Http::response('Gateway Timeout', 504),
        ]);

        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $service = app(HealthService::class);
        $service->check($station);

        Notification::assertSentTo(
            $admin,
            StationOfflineNotification::class
        );
    }

    public function test_monitoring_dashboard_returns_aggregate_stats(): void
    {
        $station = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Dashboard Stats Station',
            'slug' => 'dashboard-stats-station',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
            'health_status' => 'healthy',
        ]);

        RadioMetadataCache::create([
            'station_id' => $station->id,
            'title' => 'Title',
            'artist' => 'Artist',
            'listeners' => 15,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.radio.monitoring'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->has('stats')
            ->where('stats.total_listeners', 15)
        );
    }

    public function test_can_trigger_health_check_endpoint(): void
    {
        $station = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Probe Endpoint Station',
            'slug' => 'probe-endpoint-station',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
            'health_status' => 'healthy',
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.radio.health', ['id' => $station->id]));

        $response->assertRedirect();
    }

    public function test_discover_redsoul_radio_station(): void
    {
        Http::fake([
            'https://stream.tujuhcahaya.com/api/nowplaying*' => Http::response([
                [
                    'station' => [
                        'id' => 10,
                        'name' => 'RedSoul Radio',
                        'shortcode' => 'redsoul_radio',
                        'listen_url' => 'https://stream.tujuhcahaya.com/listen/redsoul_radio/radio.mp3',
                        'mounts' => [
                            [
                                'id' => 10,
                                'name' => '/radio.mp3 (192kbps MP3)',
                                'url' => 'https://stream.tujuhcahaya.com/listen/redsoul_radio/radio.mp3',
                                'bitrate' => 192,
                                'format' => 'mp3',
                                'is_default' => true,
                            ],
                        ],
                        'requests_enabled' => true,
                    ],
                    'listeners' => [
                        'total' => 1,
                    ],
                    'now_playing' => [
                        'song' => [
                            'title' => 'RedSoul Song',
                            'artist' => 'RedSoul Artist',
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.radio.discover'), [
            'url' => 'https://stream.tujuhcahaya.com/listen/redsoul_radio/radio.mp3',
            'provider' => 'azuracast',
        ]);

        $response->assertOk();
        $token = $response->json('token');
        $this->assertNotNull($token);

        $statusResponse = $this->actingAs($this->admin)->get(route('admin.radio.discover.status', ['token' => $token]));
        $statusResponse->assertOk();
        $statusResponse->assertJson([
            'status' => 'success',
            'url' => 'https://stream.tujuhcahaya.com/listen/redsoul_radio/radio.mp3',
            'result' => [
                'name' => 'RedSoul Radio',
                'api_base_url' => 'https://stream.tujuhcahaya.com',
                'station_identifier' => 'redsoul_radio',
                'mount_name' => '/radio.mp3 (192kbps MP3)',
                'codec' => 'mp3',
                'bitrate' => 192,
            ],
        ]);
    }

    public function test_validate_redsoul_radio_station(): void
    {
        Http::fake([
            'https://stream.tujuhcahaya.com/api/nowplaying*' => Http::response([], 200),
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.radio.validate'), [
            'url' => 'https://stream.tujuhcahaya.com/listen/redsoul_radio/radio.mp3',
            'provider' => 'azuracast',
        ]);

        $response->assertOk();
        $token = $response->json('token');
        $this->assertNotNull($token);

        $statusResponse = $this->actingAs($this->admin)->get(route('admin.radio.validate.status', ['token' => $token]));
        $statusResponse->assertOk();
        $statusResponse->assertJson([
            'status' => 'success',
            'url' => 'https://stream.tujuhcahaya.com/listen/redsoul_radio/radio.mp3',
            'result' => [
                'is_valid' => true,
            ],
        ]);
    }
}
