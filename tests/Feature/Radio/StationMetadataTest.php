<?php

namespace Tests\Feature\Radio;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Modules\Radio\DTO\MetadataInfo;
use Modules\Radio\Http\Resources\StationResource;
use Modules\Radio\Models\RadioCategory;
use Modules\Radio\Models\RadioMetadataCache;
use Modules\Radio\Models\RadioSongHistory;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Models\RadioTrack;
use Modules\Radio\Services\Analytics\MetadataPipeline;
use Modules\Radio\Services\Artwork\ArtworkResolverManager;
use Modules\Radio\Services\Artwork\ArtworkStorageService;
use Modules\Radio\Services\IcyMetadataExtractor;
use Modules\Radio\Services\Lyrics\LyricsService;
use Modules\Radio\Services\MetadataService;
use Modules\Radio\Services\ProviderManager;
use Modules\Radio\Services\UrlSafetyGuard;
use Tests\TestCase;

class StationMetadataTest extends TestCase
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
            'itunes.apple.com/*' => Http::response(['resultCount' => 0, 'results' => []], 200),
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

    public function test_refresh_metadata_route_success(): void
    {
        $station = RadioStation::create([
            'provider' => 'azuracast',
            'name' => 'Refresh Station Test',
            'slug' => 'refresh-station-test',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
            'api_base_url' => 'https://demo.azuracast.com',
            'station_identifier' => 'test_station',
        ]);

        Http::fake([
            'https://demo.azuracast.com/api/nowplaying/test_station' => Http::response([
                'now_playing' => [
                    'song' => ['title' => 'Test Title', 'artist' => 'Test Artist'],
                ],
                'listeners' => ['total' => 10],
            ], 200),
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.radio.refresh', ['id' => $station->id]));
        $response->assertRedirect();
        $this->assertEquals('success', session('inertia.flash_data.toast.type'));
    }

    public function test_refresh_metadata_route_failure(): void
    {
        $station = RadioStation::create([
            'provider' => 'icecast',
            'name' => 'Refresh Station Failure Test',
            'slug' => 'refresh-station-failure-test',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.icecast.com/radio.mp3',
            'api_base_url' => 'https://demo.icecast.com',
            'station_identifier' => '/radio.mp3',
        ]);

        Http::fake([
            'https://demo.icecast.com/status-json.xsl' => Http::response(null, 500),
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.radio.refresh', ['id' => $station->id]));
        $response->assertRedirect();
        $this->assertEquals('warning', session('inertia.flash_data.toast.type'));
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
        Http::fake([
            'https://demo.azuracast.com/api/nowplaying/test_station' => Http::response([
                'now_playing' => [
                    'song' => ['title' => 'Decoupled Song', 'artist' => 'Decoupled Artist'],
                ],
                'listeners' => ['total' => 10],
            ], 200),
            'https://n09-us.rcs.revma.com/*' => Http::response(['listeners' => 25], 200),
            'itunes.apple.com/*' => Http::response(['resultCount' => 0, 'results' => []], 200),
        ]);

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
            'itunes.apple.com/*' => Http::response(['resultCount' => 0, 'results' => []], 200),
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
            'itunes.apple.com/*' => Http::response(['resultCount' => 0, 'results' => []], 200),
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
                app(MetadataPipeline::class),
                app(ArtworkStorageService::class),
                app(UrlSafetyGuard::class),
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

        $resource = new StationResource($station->load('metadataCache'));
        $serialized = $resource->toArray(request());
        $this->assertArrayNotHasKey('lyrics', $serialized['metadata']);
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

    public function test_revma_station_page_renders_fast_without_hanging(): void
    {
        // The station page dispatches FetchStationMetadataJob synchronously when
        // QUEUE_CONNECTION=sync, which would otherwise hit the real Revma host.
        // Fake it so this test measures page render cost, not live network latency.
        Http::fake([
            'n09-us.rcs.revma.com/*' => Http::response([], 404),
        ]);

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

    public function test_metadata_service_persists_external_provider_artwork_locally(): void
    {
        Storage::fake('public');
        Http::fake([
            'https://demo.azuracast.com/api/nowplaying/test_station' => Http::response([
                'now_playing' => [
                    'song' => [
                        'title' => 'Live Song',
                        'artist' => 'Live Artist',
                        'art' => 'https://cdn.provider.example/art/live-123.jpg',
                    ],
                ],
                'listeners' => ['total' => 10],
            ], 200),
            'https://itunes.apple.com/*' => Http::response(['resultCount' => 0, 'results' => []], 200),
            // The provider-supplied external artwork must be faked too — an
            // unmatched URL would fall through to the real network.
            'https://cdn.provider.example/art/live-123.jpg' => Http::response('fake image data', 200, ['Content-Type' => 'image/jpeg']),
        ]);

        $station = RadioStation::create([
            'provider' => 'azuracast',
            'name' => 'Persist External Art Test',
            'slug' => 'persist-external-art-test',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
            'api_base_url' => 'https://demo.azuracast.com',
            'station_identifier' => 'test_station',
        ]);

        $service = app(MetadataService::class);
        $cache = $service->sync($station);

        $this->assertStringStartsWith('/storage/artwork/', $cache->artwork_url);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $cache->artwork_url));

        // The SSE fast cache must carry the local URL too, so the client never
        // sees an external URL it would re-proxy on every poll.
        $fastCache = Cache::get("radio:{$station->id}:metadata");
        $this->assertStringStartsWith('/storage/artwork/', $fastCache['artwork_url']);
    }

    public function test_metadata_service_keeps_original_external_artwork_when_download_fails(): void
    {
        Storage::fake('public');
        Http::fake([
            'https://demo.azuracast.com/api/nowplaying/test_station' => Http::response([
                'now_playing' => [
                    'song' => [
                        'title' => 'Live Song',
                        'artist' => 'Live Artist',
                        'art' => 'https://cdn.provider.example/art/fail-123.jpg',
                    ],
                ],
                'listeners' => ['total' => 10],
            ], 200),
            'https://itunes.apple.com/*' => Http::response(['resultCount' => 0, 'results' => []], 200),
            'https://cdn.provider.example/art/fail-123.jpg' => Http::response('', 500),
        ]);

        $station = RadioStation::create([
            'provider' => 'azuracast',
            'name' => 'Fail Persist Test',
            'slug' => 'fail-persist-test',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
            'api_base_url' => 'https://demo.azuracast.com',
            'station_identifier' => 'test_station',
        ]);

        $service = app(MetadataService::class);
        $cache = $service->sync($station);

        // Download failed → fail-silent fallback to the original external URL,
        // so the artwork still renders (just not same-origin).
        $this->assertSame('https://cdn.provider.example/art/fail-123.jpg', $cache->artwork_url);
    }

    public function test_metadata_service_skips_artwork_persist_for_data_and_unsafe_urls(): void
    {
        Storage::fake('public');
        Http::fake([
            'https://demo.azuracast.com/api/nowplaying/test_station' => Http::response([
                'now_playing' => [
                    'song' => [
                        'title' => 'Data Song',
                        'artist' => 'Data Artist',
                        'art' => 'data:image/jpeg;base64,/9j/4AAQSkZJRg==',
                    ],
                ],
                'listeners' => ['total' => 10],
            ], 200),
            'https://itunes.apple.com/*' => Http::response(['resultCount' => 0, 'results' => []], 200),
        ]);

        $station = RadioStation::create([
            'provider' => 'azuracast',
            'name' => 'Data Art Test',
            'slug' => 'data-art-test',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
            'api_base_url' => 'https://demo.azuracast.com',
            'station_identifier' => 'test_station',
        ]);

        $service = app(MetadataService::class);
        $cache = $service->sync($station);

        // data: URIs are never fetched — the original value is preserved.
        $this->assertSame('data:image/jpeg;base64,/9j/4AAQSkZJRg==', $cache->artwork_url);
    }

    public function test_metadata_service_debounces_flapping_and_stuck_stream_metadata_within_cooldown(): void
    {
        $station = RadioStation::create([
            'provider' => 'azuracast',
            'name' => 'Debounce FM',
            'slug' => 'debounce-fm',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
            'api_base_url' => 'https://demo.azuracast.com',
            'station_identifier' => 'debounce_station',
        ]);

        $service = app(MetadataService::class);

        // 1. First play: "Starlight" by "Muse"
        $metaInfo1 = new MetadataInfo(
            title: 'Starlight',
            artist: 'Muse',
            listeners: 15
        );
        $service->processMetadataUpdate($station, $metaInfo1);

        $this->assertEquals(1, RadioSongHistory::where('station_id', $station->id)->count());

        $track = RadioTrack::where('canonical_title', 'Starlight')->first();
        $this->assertNotNull($track);
        $this->assertEquals(1, $track->play_count);

        // 2. Stream flaps: drops to "Station Jingle" / "Offline"
        $metaInfoFlap = new MetadataInfo(
            title: 'Debounce FM Station ID',
            artist: 'Debounce FM',
            listeners: 15
        );
        $service->processMetadataUpdate($station, $metaInfoFlap);

        // 3. Stream bounces back to "Starlight" by "Muse" within 30 seconds
        $metaInfo2 = new MetadataInfo(
            title: 'Starlight',
            artist: 'Muse',
            listeners: 15
        );
        $service->processMetadataUpdate($station, $metaInfo2);

        // History record count for "Starlight" must NOT increase because < 180s cooldown
        $this->assertEquals(1, RadioSongHistory::where('station_id', $station->id)->where('title', 'Starlight')->count());
        $this->assertEquals(1, $track->fresh()->play_count);
    }
}
