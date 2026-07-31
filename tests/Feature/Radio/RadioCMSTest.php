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
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Modules\Radio\DTO\MetadataInfo;
use Modules\Radio\Events\StationCreated;
use Modules\Radio\Events\StationDeleted;
use Modules\Radio\Events\StationUpdated;
use Modules\Radio\Http\Resources\StationResource;
use Modules\Radio\Models\RadioCategory;
use Modules\Radio\Models\RadioMetadataCache;
use Modules\Radio\Models\RadioSongHistory;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Models\RadioStationHealthLog;
use Modules\Radio\Notifications\StationOfflineNotification;
use Modules\Radio\Services\Artwork\ArtworkResolverManager;
use Modules\Radio\Services\Artwork\ItunesArtworkResolver;
use Modules\Radio\Services\DiscoveryService;
use Modules\Radio\Services\HealthService;
use Modules\Radio\Services\IcyMetadataExtractor;
use Modules\Radio\Services\Lyrics\ChartlyricsProvider;
use Modules\Radio\Services\Lyrics\LyricsService;
use Modules\Radio\Services\Lyrics\XLocalProvider;
use Modules\Radio\Services\MetadataService;
use Modules\Radio\Services\ProviderManager;
use Modules\Radio\Services\StationService;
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

        // Update station with expired dates (starts 10 days ago, ended yesterday)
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

    public function test_metadata_service_respects_custom_source_mode(): void
    {
        $category = RadioCategory::create(['name' => 'Test Cat', 'slug' => 'test-cat']);
        $station = RadioStation::create([
            'category_id' => $category->id,
            'name' => 'Prambors Test',
            'slug' => 'prambors-test',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://relay.mrn.co.id/listen/pjkt/radio.mp3',
            'settings_json' => [
                'metadata_source' => 'custom',
                'custom_title' => 'Custom Prambors Show',
                'custom_artist' => 'Prambors DJ',
            ],
        ]);

        $service = app(MetadataService::class);
        $cache = $service->sync($station);

        $this->assertInstanceOf(RadioMetadataCache::class, $cache);
        $this->assertEquals('Custom Prambors Show', $cache->title);
        $this->assertEquals('Prambors DJ', $cache->artist);
    }

    public function test_metadata_service_decouples_listener_count_source(): void
    {
        $category = RadioCategory::create(['name' => 'Test Cat 2', 'slug' => 'test-cat-2']);
        $station = RadioStation::create([
            'category_id' => $category->id,
            'name' => 'Prambors Decoupled',
            'slug' => 'prambors-decoupled',
            'status' => 'published',
            'visibility' => 'public',
            'provider' => 'azuracast',
            'stream_url' => 'https://relay.mrn.co.id/listen/pjkt/radio.mp3',
            'api_base_url' => 'https://demo.azuracast.com',
            'station_identifier' => 'test_station',
            'supports_listeners' => true,
            'settings_json' => [
                'listener_source' => 'custom',
                'listener_stats_url' => 'https://n09-us.rcs.revma.com/h77wwp48kxcwv',
            ],
        ]);

        $service = app(MetadataService::class);
        $cache = $service->sync($station);

        $this->assertInstanceOf(RadioMetadataCache::class, $cache);
        $this->assertNotEmpty($cache->title);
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
        $this->assertDatabaseHas('radio_taxonomies', ['id' => $category->id]);
    }

    public function test_user_role_cannot_view_stations(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $response = $this->actingAs($user)->get(route('admin.radio.stations.index'));

        $response->assertForbidden();
    }

    public function test_metadata_service_writes_song_history_on_track_change(): void
    {
        Http::fake([
            'https://demo.azuracast.com/api/nowplaying/test_station' => Http::response([
                'now_playing' => [
                    'song' => [
                        'title' => 'New Active Song',
                        'artist' => 'Artist X',
                    ],
                ],
                'listeners' => ['total' => 5],
            ], 200),
        ]);

        $station = RadioStation::create([
            'provider' => 'azuracast',
            'name' => 'History Test',
            'slug' => 'history-test',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
            'api_base_url' => 'https://demo.azuracast.com',
            'station_identifier' => 'test_station',
        ]);

        $service = app(MetadataService::class);
        $service->sync($station);

        $this->assertDatabaseHas('radio_song_history', [
            'station_id' => $station->id,
            'title' => 'New Active Song',
            'artist' => 'Artist X',
        ]);
    }

    public function test_metadata_service_triggers_icy_stream_fallback_on_provider_error(): void
    {
        Http::fake([
            'https://demo.azuracast.com/api/nowplaying/test_station' => Http::response(null, 500),
        ]);

        $station = RadioStation::create([
            'provider' => 'azuracast',
            'name' => 'Fallback Test',
            'slug' => 'fallback-test',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
            'api_base_url' => 'https://demo.azuracast.com',
            'station_identifier' => 'test_station',
        ]);

        $mockService = $this->getMockBuilder(MetadataService::class)
            ->setConstructorArgs([
                app(ProviderManager::class),
                app(ArtworkResolverManager::class),
                app(LyricsService::class),
                app(IcyMetadataExtractor::class),
            ])
            ->onlyMethods(['extractFromIcyStream'])
            ->getMock();

        $mockService->expects($this->once())
            ->method('extractFromIcyStream')
            ->willReturn(new MetadataInfo('Stream Fallback Title', 'Stream Fallback Artist', 0, null, []));

        $cache = $mockService->sync($station);

        $this->assertEquals('Stream Fallback Title', $cache->title);
        $this->assertEquals('Stream Fallback Artist', $cache->artist);
    }

    public function test_song_history_endpoint_returns_json_history_list(): void
    {
        $station = RadioStation::create([
            'provider' => 'azuracast',
            'name' => 'History Endpoint Test',
            'slug' => 'history-endpoint-test',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
        ]);

        RadioSongHistory::create([
            'station_id' => $station->id,
            'title' => 'Yesterday',
            'artist' => 'The Beatles',
            'played_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.radio.stations.history', ['id' => $station->id]));

        $response->assertOk();
        $response->assertJsonFragment([
            'title' => 'Yesterday',
            'artist' => 'The Beatles',
        ]);
    }

    public function test_itunes_artwork_resolver_resolves_high_res_artwork(): void
    {
        Storage::fake('public');
        Http::fake([
            'https://itunes.apple.com/search*' => Http::response([
                'results' => [
                    [
                        'artistName' => 'Michael Jackson',
                        'trackName' => 'Beat It',
                        'artworkUrl100' => 'https://example.com/cover/100x100bb.jpg',
                    ],
                ],
            ], 200),
            'https://example.com/cover/600x600bb.jpg' => Http::response('fake image data', 200, ['Content-Type' => 'image/jpeg']),
        ]);

        $resolver = app(ItunesArtworkResolver::class);
        $artwork = $resolver->resolve('Beat It', 'Michael Jackson');

        $this->assertStringStartsWith('/storage/artwork/', $artwork);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $artwork));
    }

    public function test_chartlyrics_provider_resolves_lyrics_from_xml(): void
    {
        Http::fake([
            'http://api.chartlyrics.com/apiv1.asmx/SearchLyricDirect*' => Http::response(
                '<GetLyricResult><Lyric>They told him don\'t you ever come around here...</Lyric></GetLyricResult>',
                200
            ),
        ]);

        $provider = new ChartlyricsProvider;
        $lyrics = $provider->fetch('Beat It', 'Michael Jackson');

        $this->assertStringContainsString('They told him', $lyrics);
    }

    public function test_xlocal_provider_resolves_and_matches_lrc_files(): void
    {
        Storage::fake('local');

        Storage::disk('local')->put('lyrics/lrc/Pharrell Williams - Happy.lrc', '[00:01.00] Clean lyrics content');

        $provider = new XLocalProvider;

        // Smart match: Happy (From "Despicable Me 2")
        $lyrics1 = $provider->fetch('Happy (From "Despicable Me 2")', 'Pharrell Williams');
        $this->assertStringContainsString('Clean lyrics content', $lyrics1);

        // Delete the first file to test title-only fallback match
        Storage::disk('local')->delete('lyrics/lrc/Pharrell Williams - Happy.lrc');
        Storage::disk('local')->put('lyrics/lrc/happy.lrc', '[00:01.00] Happy only content');

        $lyrics2 = $provider->fetch('Happy (From "Despicable Me 2")', 'Pharrell Williams');
        $this->assertStringContainsString('Happy only content', $lyrics2);
    }

    public function test_metadata_service_enriches_artwork_and_lyrics_on_sync(): void
    {
        Storage::fake('public');
        Http::fake([
            'https://demo.azuracast.com/api/nowplaying/test_station' => Http::response([
                'now_playing' => [
                    'song' => [
                        'title' => 'Beat It',
                        'artist' => 'Michael Jackson',
                    ],
                ],
                'listeners' => ['total' => 10],
            ], 200),
            'https://itunes.apple.com/search*' => Http::response([
                'results' => [
                    [
                        'artistName' => 'Michael Jackson',
                        'trackName' => 'Beat It',
                        'artworkUrl100' => 'https://example.com/100x100bb.jpg',
                    ],
                ],
            ], 200),
            'https://example.com/600x600bb.jpg' => Http::response('fake image data', 200, ['Content-Type' => 'image/jpeg']),
            'http://api.chartlyrics.com/apiv1.asmx/SearchLyricDirect*' => Http::response(
                '<GetLyricResult><Lyric>They told him don\'t you ever come around here...</Lyric></GetLyricResult>',
                200
            ),
        ]);

        $station = RadioStation::create([
            'provider' => 'azuracast',
            'name' => 'Enrichment Test',
            'slug' => 'enrichment-test',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
            'api_base_url' => 'https://demo.azuracast.com',
            'station_identifier' => 'test_station',
            'supports_artwork' => true,
            'settings_json' => [
                'artwork_source' => 'itunes',
                'lyrics_enabled' => true,
                'lyrics_provider' => 'chartlyrics',
            ],
        ]);

        $service = app(MetadataService::class);
        $cache = $service->sync($station);

        $this->assertStringStartsWith('/storage/artwork/', $cache->artwork_url);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $cache->artwork_url));
        $this->assertDatabaseHas('radio_lyrics_cache', [
            'artist' => 'Michael Jackson',
            'title' => 'Beat It',
            'lyrics' => 'They told him don\'t you ever come around here...',
        ]);

        // Lyrics are cached in the DB and served via a dedicated endpoint when needed
        $resource = new StationResource($station->load('metadataCache'));
        $serialized = $resource->toArray(request());
        $this->assertArrayNotHasKey('lyrics', $serialized['metadata']);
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

        // Make stream return failure (offline)
        Http::fake([
            'https://demo.azuracast.com/radio/8010/radio.mp3' => Http::response('Gateway Timeout', 504),
        ]);

        // Create an admin user who should receive notifications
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
            ->where('stats.healthy_count', 2) // 1 test + 1 demo seed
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

        // Create some song play history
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

    public function test_station_crud_writes_audit_logs(): void
    {
        $this->actingAs($this->admin);

        // 1. Create triggers station.created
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

        // 2. Update triggers station.updated
        app(StationService::class)->update($station, [
            'name' => 'Audit Station Updated',
        ]);

        $this->assertDatabaseHas('radio_audit_logs', [
            'action' => 'station.updated',
            'auditable_id' => $station->id,
        ]);

        // 3. Delete triggers station.deleted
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

        // Initial create is version 1
        $this->assertDatabaseHas('radio_station_revisions', [
            'station_id' => $station->id,
            'version' => 1,
            'name' => 'Revision Station',
        ]);

        // First update triggers version 2
        app(StationService::class)->update($station, [
            'name' => 'Revision Station New Name',
        ]);

        $this->assertDatabaseHas('radio_station_revisions', [
            'station_id' => $station->id,
            'version' => 2,
            'name' => 'Revision Station New Name',
        ]);
    }

    public function test_export_endpoint_returns_json_file(): void
    {
        RadioStation::create([
            'provider' => 'manual',
            'name' => 'Export Station',
            'slug' => 'export-station',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.radio.stations.export'));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/json');
        $response->assertJsonFragment([
            'name' => 'Export Station',
            'slug' => 'export-station',
        ]);
    }

    public function test_import_endpoint_resolves_conflict_policies(): void
    {
        $station = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Conflict Station',
            'slug' => 'conflict-station',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
        ]);

        // Create export JSON payload
        $importPayload = [
            [
                'name' => 'Conflict Station',
                'slug' => 'conflict-station',
                'provider' => 'manual',
                'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
                'category_name' => 'Imported Category',
            ],
            [
                'name' => 'Brand New Station',
                'slug' => 'brand-new-station',
                'provider' => 'manual',
                'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
            ],
        ];

        $json = json_encode($importPayload);
        $tempFile = tempnam(sys_get_temp_dir(), 'import').'.json';
        file_put_contents($tempFile, $json);

        $uploadedFile = new UploadedFile(
            $tempFile,
            'import.json',
            'application/json',
            null,
            true
        );

        // 1. Test "skip" policy
        $response = $this->actingAs($this->admin)->post(route('admin.radio.stations.import'), [
            'file' => $uploadedFile,
            'policy' => 'skip',
        ]);

        $response->assertRedirect();
        // Skip Conflict Station, Import Brand New Station
        $this->assertDatabaseHas('radio_stations', ['slug' => 'brand-new-station']);

        // 2. Test "rename" policy
        $response2 = $this->actingAs($this->admin)->post(route('admin.radio.stations.import'), [
            'file' => $uploadedFile,
            'policy' => 'rename',
        ]);

        $response2->assertRedirect();
        // Conflict station should be duplicated with suffix
        $this->assertDatabaseHas('radio_stations', ['slug' => 'conflict-station-1']);

        @unlink($tempFile);
    }

    public function test_public_api_index_lists_published_stations_with_filters(): void
    {
        $station = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Public API Station',
            'slug' => 'public-api-station',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
        ]);

        $privateStation = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Private API Station',
            'slug' => 'private-api-station',
            'status' => 'published',
            'visibility' => 'private',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
        ]);

        $response = $this->getJson(route('api.radio.stations.index'));

        $response->assertOk();
        $response->assertJsonCount(2, 'data'); // 1 test + 1 demo seed
        $response->assertJsonFragment([
            'slug' => 'public-api-station',
        ]);
        $response->assertJsonMissing(['slug' => 'private-api-station']);

        // Test search filter
        $responseSearch = $this->getJson(route('api.radio.stations.index', ['search' => 'Public']));
        $responseSearch->assertOk();
        $responseSearch->assertJsonCount(1, 'data');

        $responseSearchEmpty = $this->getJson(route('api.radio.stations.index', ['search' => 'NoneMatching']));
        $responseSearchEmpty->assertOk();
        $responseSearchEmpty->assertJsonCount(0, 'data');
    }

    public function test_public_api_show_returns_station_details(): void
    {
        $station = RadioStation::create([
            'provider' => 'manual',
            'name' => 'API Show Station',
            'slug' => 'api-show-station',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
        ]);

        $response = $this->getJson(route('api.radio.stations.show', ['slug' => 'api-show-station']));

        $response->assertOk();
        $response->assertJsonFragment([
            'name' => 'API Show Station',
            'slug' => 'api-show-station',
        ]);
    }

    public function test_public_api_nowplaying_returns_live_metadata(): void
    {
        $station = RadioStation::create([
            'provider' => 'manual',
            'name' => 'API NowPlaying Station',
            'slug' => 'api-nowplaying-station',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
        ]);

        RadioMetadataCache::create([
            'station_id' => $station->id,
            'title' => 'Rock You',
            'artist' => 'Queen',
            'listeners' => 12,
        ]);

        $response = $this->getJson(route('api.radio.stations.nowplaying', ['slug' => 'api-nowplaying-station']));

        $response->assertOk();
        $response->assertJsonFragment([
            'title' => 'Rock You',
            'artist' => 'Queen',
            'listeners' => 12,
        ]);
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

        // Check discovery status (should be immediate/sync)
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

        // Check validation status (should be immediate/sync)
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

    public function test_revma_station_page_renders_fast_without_hanging(): void
    {
        $station = RadioStation::create([
            'provider' => 'revma',
            'name' => 'Revma Test Station',
            'slug' => 'revma-test-station',
            'country' => 'Indonesia',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://n09-us.rcs.revma.com/h77wwp48kxcwv',
            'api_base_url' => 'https://n09-us.rcs.revma.com',
        ]);

        $startTime = microtime(true);
        $response = $this->get(route('radio.show', ['country' => 'indonesia', 'slug' => 'revma-test-station']));
        $duration = microtime(true) - $startTime;

        $response->assertOk();
        $this->assertLessThan(2.0, $duration, 'Revma station page render took too long: '.$duration.'s');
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
}
