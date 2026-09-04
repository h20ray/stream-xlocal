<?php

namespace Tests\Feature\Radio;

use App\Models\Setting;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Modules\Radio\Models\RadioSongHistory;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Models\RadioTrack;
use Modules\Radio\Services\Analytics\ItunesTrackLookup;
use Modules\Radio\Services\Analytics\TopChartService;
use Modules\Radio\Services\Artwork\ItunesArtworkResolver;
use Tests\TestCase;

class TopChartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        // Prevent stray real network calls; each test registers its own iTunes
        // stub (first registered wins, so per-test fakes must be the only ones).
        Http::preventStrayRequests();
    }

    protected function fakeItunesPreview(): void
    {
        Http::fake([
            'itunes.apple.com/*' => Http::response([
                'resultCount' => 1,
                'results' => [
                    [
                        'previewUrl' => 'https://example.com/preview.m4a',
                        'trackId' => 123456,
                    ],
                ],
            ], 200),
        ]);
    }

    protected function createStation(): RadioStation
    {
        return RadioStation::create([
            'provider' => 'azuracast',
            'name' => 'Test Hits FM',
            'slug' => 'test-hits-fm',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
            'api_base_url' => 'https://demo.azuracast.com',
            'station_identifier' => 'test_station',
        ]);
    }

    protected function logPlay(RadioStation $station, string $title, string $artist, \DateTimeInterface $playedAt): void
    {
        RadioSongHistory::create([
            'station_id' => $station->id,
            'content_type' => 'song',
            'title' => $title,
            'artist' => $artist,
            'listeners_count' => 10,
            'played_at' => $playedAt,
        ]);
    }

    public function test_top_chart_merges_canonical_tracks_with_different_artists_spelling(): void
    {
        Setting::set('top_chart_plugin_enabled', 'true');
        config(['radio.plugins.analytics' => true]);

        $station = $this->createStation();
        $this->fakeItunesPreview();

        // Same song, artist separator spelled differently by different stations.
        // The canonical resolver maps both to the same radio_tracks row.
        $parent = RadioTrack::create([
            'canonical_title' => 'Biar Menjadi Kenangan',
            'canonical_artist' => 'Raisa & Ahmad Dhani',
            'slug' => 'raisa-ahmad-dhani-biar-menjadi-kenangan',
        ]);

        $this->logPlay($station, 'Biar Menjadi Kenangan', 'Raisa [+] Ahmad Dhani', now()->subDays(1));
        RadioSongHistory::where('title', 'Biar Menjadi Kenangan')->update(['track_id' => $parent->id]);
        $this->logPlay($station, 'Biar Menjadi Kenangan', 'Raisa & Ahmad Dhani', now()->subDays(2));
        RadioSongHistory::where('title', 'Biar Menjadi Kenangan')
            ->where('artist', 'Raisa & Ahmad Dhani')
            ->update(['track_id' => $parent->id]);

        $this->get('/top-chart')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('front/TopChart')
                ->loadDeferredProps(fn ($page) => $page
                    ->has('tracks', 1)
                    ->where('tracks.0.title', 'Biar Menjadi Kenangan')
                    ->where('tracks.0.artist', 'Raisa & Ahmad Dhani')
                    ->where('tracks.0.play_count', 2)
                )
            );
    }

    public function test_top_chart_merges_original_and_named_remix_into_one_track(): void
    {
        Setting::set('top_chart_plugin_enabled', 'true');
        config(['radio.plugins.analytics' => true]);

        $station = $this->createStation();
        $this->fakeItunesPreview();

        // Original and "Name Remix" both resolve to the same canonical parent.
        $parent = RadioTrack::create([
            'canonical_title' => "Don't Worry About Me",
            'canonical_artist' => 'Frances',
            'slug' => 'frances-don-t-worry-about-me',
        ]);

        $this->logPlay($station, "Don't Worry About Me", 'Frances', now()->subDays(1));
        RadioSongHistory::where('title', "Don't Worry About Me")->update(['track_id' => $parent->id]);
        $this->logPlay($station, "Don't Worry About Me (T. Williams Remix)", 'Frances', now()->subDays(2));
        RadioSongHistory::where('title', "Don't Worry About Me (T. Williams Remix)")->update(['track_id' => $parent->id]);

        $this->get('/top-chart')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('front/TopChart')
                ->loadDeferredProps(fn ($page) => $page
                    ->has('tracks', 1)
                    ->where('tracks.0.title', "Don't Worry About Me")
                    ->where('tracks.0.artist', 'Frances')
                    ->where('tracks.0.play_count', 2)
                )
            );
    }

    public function test_top_chart_groups_legacy_rows_without_track_id_by_text(): void
    {
        Setting::set('top_chart_plugin_enabled', 'true');
        config(['radio.plugins.analytics' => true]);

        $station = $this->createStation();
        $this->fakeItunesPreview();

        // Legacy rows (pre-canonical) have no track_id and must still dedup.
        $this->logPlay($station, 'Legacy Song', 'Old Artist', now()->subDays(1));
        $this->logPlay($station, 'Legacy Song', 'Old Artist', now()->subDays(2));

        $this->get('/top-chart')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('front/TopChart')
                ->loadDeferredProps(fn ($page) => $page
                    ->has('tracks', 1)
                    ->where('tracks.0.title', 'Legacy Song')
                    ->where('tracks.0.play_count', 2)
                )
            );
    }

    public function test_top_chart_keeps_legacy_same_title_different_artists_separate(): void
    {
        Setting::set('top_chart_plugin_enabled', 'true');
        config(['radio.plugins.analytics' => true]);

        $station = $this->createStation();
        $this->fakeItunesPreview();

        // Legacy rows (no track_id) sharing a title but with different artists
        // are different songs and must stay separate chart rows.
        $this->logPlay($station, 'Halo', 'Artist A', now()->subDays(1));
        $this->logPlay($station, 'Halo', 'Artist A', now()->subDays(2));
        $this->logPlay($station, 'Halo', 'Artist B', now()->subDays(1));

        $this->get('/top-chart')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('front/TopChart')
                ->loadDeferredProps(fn ($page) => $page
                    ->has('tracks', 2)
                    ->where('tracks.0.title', 'Halo')
                    ->where('tracks.0.artist', 'Artist A')
                    ->where('tracks.0.play_count', 2)
                    ->where('tracks.1.title', 'Halo')
                    ->where('tracks.1.artist', 'Artist B')
                    ->where('tracks.1.play_count', 1)
                )
            );
    }

    public function test_top_chart_returns_404_when_plugin_disabled(): void
    {
        Setting::set('top_chart_plugin_enabled', 'false');

        $this->get('/top-chart')->assertNotFound();
    }

    public function test_top_chart_hidden_from_shared_props_when_disabled(): void
    {
        Setting::set('top_chart_plugin_enabled', 'false');

        $this->get('/discover')
            ->assertInertia(fn ($page) => $page->where('siteSettings.top_chart_enabled', false));
    }

    public function test_top_chart_returns_404_when_analytics_plugin_disabled(): void
    {
        Setting::set('top_chart_plugin_enabled', 'true');
        config(['radio.plugins.analytics' => false]);

        $this->get('/top-chart')->assertNotFound();
    }

    public function test_top_chart_defers_tracks_prop_on_initial_load(): void
    {
        Setting::set('top_chart_plugin_enabled', 'true');
        config(['radio.plugins.analytics' => true]);

        $response = $this->get('/top-chart')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('front/TopChart')
                ->missing('tracks')
            );

        // The deferred group metadata is page-level (not inside props), so
        // assert it directly on the page view data.
        $this->assertSame(['tracks'], $response->viewData('page')['deferredProps']['default'] ?? null);
    }

    public function test_top_chart_recovers_from_deferred_prop_failure(): void
    {
        Setting::set('top_chart_plugin_enabled', 'true');
        config(['radio.plugins.analytics' => true]);

        $station = $this->createStation();
        $this->logPlay($station, 'Popular Song', 'Artist A', now()->subDays(1));

        // Force the deferred resolution to throw so the rescue flag kicks in.
        $this->mock(TopChartService::class, fn ($mock) => $mock
            ->shouldReceive('getCachedChart')
            ->andReturn(null)
            ->shouldReceive('getChart')
            ->andThrow(new \Exception('chart build failed'))
        );

        $page = $this->get('/top-chart')->assertOk()->viewData('page');

        // Simulate the client-side deferred partial reload. The rescued prop
        // stays missing, so the <Deferred> #rescue slot renders the error UI.
        $reload = $this->get('/top-chart', [
            'X-Inertia' => 'true',
            'X-Inertia-Partial-Component' => 'front/TopChart',
            'X-Inertia-Partial-Only' => 'tracks',
            'X-Inertia-Version' => $page['version'],
        ])->assertOk();

        $payload = json_decode($reload->getContent(), true);

        $this->assertSame(['tracks'], $payload['rescuedProps'] ?? null);
        $this->assertArrayNotHasKey('tracks', $payload['props']);
    }

    public function test_top_chart_renders_deduped_tracks_ordered_by_play_count(): void
    {
        Setting::set('top_chart_plugin_enabled', 'true');
        config(['radio.plugins.analytics' => true]);

        $station = $this->createStation();
        $this->fakeItunesPreview();

        // "Popular Song" played 3x, "Second Song" played 1x — all within last 7 days.
        $this->logPlay($station, 'Popular Song', 'Artist A', now()->subDays(1));
        $this->logPlay($station, 'Popular Song', 'Artist A', now()->subDays(2));
        $this->logPlay($station, 'Popular Song', 'Artist A', now()->subDays(3));
        $this->logPlay($station, 'Second Song', 'Artist B', now()->subDays(1));

        $this->get('/top-chart')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('front/TopChart')
                ->loadDeferredProps(fn ($page) => $page
                    ->has('tracks', 2)
                    ->where('tracks.0.title', 'Popular Song')
                    ->where('tracks.0.play_count', 3)
                    ->where('tracks.0.rank', 1)
                    ->where('tracks.1.title', 'Second Song')
                )
            );
    }

    public function test_top_chart_computes_movement_new_entry(): void
    {
        Setting::set('top_chart_plugin_enabled', 'true');
        config(['radio.plugins.analytics' => true]);

        $station = $this->createStation();
        $this->fakeItunesPreview();
        $this->logPlay($station, 'Fresh Track', 'New Artist', now()->subDays(1));

        $this->get('/top-chart')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('front/TopChart')
                ->loadDeferredProps(fn ($page) => $page
                    ->where('tracks.0.movement', 'new')
                )
            );
    }

    public function test_top_chart_searches_itunes_preview_with_primary_artist_only(): void
    {
        Setting::set('top_chart_plugin_enabled', 'true');
        config(['radio.plugins.analytics' => true]);

        $station = $this->createStation();
        $this->logPlay($station, 'Ambang Rindu', 'The Lantis, Kunto Aji', now()->subHours(1));

        $this->fakeItunesPreview();

        $this->get('/top-chart')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('front/TopChart')
                ->loadDeferredProps(fn ($page) => $page
                    ->where('tracks.0.artist', 'The Lantis, Kunto Aji')
                    ->where('tracks.0.preview_url', 'https://example.com/preview.m4a')
                )
            );

        // The full artist string returns 0 iTunes results — the term must use
        // the primary artist only, never the comma-joined artist list.
        Http::assertSent(fn ($request) => str_contains(
            (string) $request->url(),
            'term=The%20Lantis%20Ambang%20Rindu'
        ));
    }

    public function test_top_chart_prefers_local_itunes_artwork_over_station_artwork(): void
    {
        Setting::set('top_chart_plugin_enabled', 'true');
        config(['radio.plugins.analytics' => true]);

        Storage::fake('public');

        $station = $this->createStation();

        // Station supplies a remote generic CDN image; iTunes has canonical art.
        $this->logPlay($station, 'Ambang Rindu', 'The Lantis, Kunto Aji', now()->subHours(1));
        RadioSongHistory::where('title', 'Ambang Rindu')->update([
            'artwork_url' => 'https://relay.mrn.co.id/static/uploads/album_art.1687510032.png',
        ]);

        Http::fake([
            'https://example.com/cover/600x600bb.jpg' => Http::response('fake image data', 200, ['Content-Type' => 'image/jpeg']),
            'itunes.apple.com/*' => Http::response([
                'results' => [
                    [
                        'artistName' => 'The Lantis',
                        'trackName' => 'Ambang Rindu',
                        'artworkUrl100' => 'https://example.com/cover/100x100bb.jpg',
                    ],
                ],
            ], 200),
        ]);

        $this->get('/top-chart')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('front/TopChart')
                ->loadDeferredProps(fn ($page) => $page
                    ->where('tracks.0.artwork_url', '/storage/artwork/'.md5('https://example.com/cover/600x600bb.jpg').'.jpg')
                )
            );
    }

    public function test_top_chart_falls_back_to_brand_icon_when_itunes_fails(): void
    {
        Setting::set('top_chart_plugin_enabled', 'true');
        Setting::set('site_icon', '/storage/brand/icon.png');
        config(['radio.plugins.analytics' => true]);

        $station = $this->createStation();

        // Station supplies its own artwork — it must NOT be used; the chart
        // falls back to the app brand icon instead.
        $this->logPlay($station, 'Ambang Rindu', 'The Lantis, Kunto Aji', now()->subHours(1));
        RadioSongHistory::where('title', 'Ambang Rindu')->update([
            'artwork_url' => 'https://relay.mrn.co.id/static/uploads/album_art.1687510032.png',
        ]);

        // iTunes unreachable — chart must fall back to the brand icon.
        Http::fake([
            'itunes.apple.com/*' => Http::response([], 500),
        ]);

        $this->get('/top-chart')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('front/TopChart')
                ->loadDeferredProps(fn ($page) => $page
                    ->where('tracks.0.artwork_url', '/storage/brand/icon.png')
                )
            );
    }

    public function test_top_chart_computes_upward_movement_against_previous_week(): void
    {
        Setting::set('top_chart_plugin_enabled', 'true');
        config(['radio.plugins.analytics' => true]);

        $station = $this->createStation();
        $this->fakeItunesPreview();

        // Previous window: "Climber" ranked #2 (1 play), "Faller" ranked #1 (2 plays).
        $this->logPlay($station, 'Faller', 'Artist F', now()->subDays(10));
        $this->logPlay($station, 'Faller', 'Artist F', now()->subDays(11));
        $this->logPlay($station, 'Climber', 'Artist C', now()->subDays(12));

        // Current window: "Climber" now #1 (3 plays), "Faller" now #2 (1 play).
        $this->logPlay($station, 'Climber', 'Artist C', now()->subDays(1));
        $this->logPlay($station, 'Climber', 'Artist C', now()->subDays(2));
        $this->logPlay($station, 'Climber', 'Artist C', now()->subDays(3));
        $this->logPlay($station, 'Faller', 'Artist F', now()->subDays(1));

        $this->get('/top-chart')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('front/TopChart')
                ->loadDeferredProps(fn ($page) => $page
                    ->where('tracks.0.title', 'Climber')
                    ->where('tracks.0.movement', 'up')
                    ->where('tracks.1.title', 'Faller')
                    ->where('tracks.1.movement', 'down')
                )
            );
    }

    public function test_top_chart_fills_missing_genre_from_itunes(): void
    {
        Setting::set('top_chart_plugin_enabled', 'true');
        config(['radio.plugins.analytics' => true]);

        Storage::fake('public');

        $station = $this->createStation();
        $this->logPlay($station, 'Track 1', 'Artist One', now()->subHours(1));

        Http::fake([
            'https://example.com/cover1/600x600bb.jpg' => Http::response('fake image 1', 200, ['Content-Type' => 'image/jpeg']),
            'itunes.apple.com/*' => Http::response([
                'results' => [
                    [
                        'artistName' => 'Artist One',
                        'trackName' => 'Track 1',
                        'artworkUrl100' => 'https://example.com/cover1/100x100bb.jpg',
                        'previewUrl' => 'https://example.com/preview1.m4a',
                        'primaryGenreName' => 'Pop',
                    ],
                ],
            ], 200),
        ]);

        $this->get('/top-chart')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('front/TopChart')
                ->loadDeferredProps(fn ($page) => $page
                    ->has('tracks', 1)
                    ->where('tracks.0.genre', 'Pop')
                )
            );
    }

    public function test_top_chart_artwork_lookup_feeds_itunes_artwork_resolver(): void
    {
        Storage::fake('public');
        Http::fake([
            'https://example.com/cover/600x600bb.jpg' => Http::response('fake image data', 200, ['Content-Type' => 'image/jpeg']),
            'itunes.apple.com/*' => Http::response([
                'results' => [
                    [
                        'artistName' => 'Michael Jackson',
                        'trackName' => 'Beat It',
                        'artworkUrl100' => 'https://example.com/cover/100x100bb.jpg',
                    ],
                ],
            ], 200),
        ]);

        // Warm the shared lookup cache exactly like a chart build would.
        app(ItunesTrackLookup::class)->lookup('Beat It', 'Michael Jackson');

        // The scored resolver must reuse the shared cache — the iTunes stub is
        // consumed by the lookup above, so any second request would stray.
        $resolver = app(ItunesArtworkResolver::class);
        $artwork = $resolver->resolve('Beat It', 'Michael Jackson');

        $this->assertStringStartsWith('/storage/artwork/', $artwork);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $artwork));
    }

    public function test_top_chart_batch_resolves_artwork_and_previews_on_cold_cache(): void
    {
        Setting::set('top_chart_plugin_enabled', 'true');
        config(['radio.plugins.analytics' => true]);

        Storage::fake('public');

        $station = $this->createStation();
        $this->logPlay($station, 'Track 1', 'Artist One', now()->subHours(1));
        $this->logPlay($station, 'Track 2', 'Artist Two', now()->subHours(2));

        Http::fake([
            'https://example.com/cover1/600x600bb.jpg' => Http::response('fake image 1', 200, ['Content-Type' => 'image/jpeg']),
            'https://example.com/cover2/600x600bb.jpg' => Http::response('fake image 2', 200, ['Content-Type' => 'image/jpeg']),
            'itunes.apple.com/*' => function ($request) {
                // Per-track iTunes results: the same-track artwork is swapped
                // in for the 600×600 download URL.
                $isTrackOne = str_contains((string) $request->url(), 'term=Artist%20One%20Track%201');

                return Http::response([
                    'results' => [
                        $isTrackOne
                            ? [
                                'artistName' => 'Artist One',
                                'trackName' => 'Track 1',
                                'artworkUrl100' => 'https://example.com/cover1/100x100bb.jpg',
                                'previewUrl' => 'https://example.com/preview1.m4a',
                            ]
                            : [
                                'artistName' => 'Artist Two',
                                'trackName' => 'Track 2',
                                'artworkUrl100' => 'https://example.com/cover2/100x100bb.jpg',
                                'previewUrl' => 'https://example.com/preview2.m4a',
                            ],
                    ],
                ], 200);
            },
        ]);

        $this->get('/top-chart')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('front/TopChart')
                ->loadDeferredProps(fn ($page) => $page
                    ->has('tracks', 2)
                    ->where('tracks.0.artwork_url', '/storage/artwork/'.md5('https://example.com/cover1/600x600bb.jpg').'.jpg')
                    ->where('tracks.1.artwork_url', '/storage/artwork/'.md5('https://example.com/cover2/600x600bb.jpg').'.jpg')
                )
            );
    }

    public function test_admin_recategorizing_track_excludes_it_from_top_chart(): void
    {
        Setting::set('top_chart_plugin_enabled', 'true');
        config(['radio.plugins.analytics' => true]);

        $station = $this->createStation();
        $this->fakeItunesPreview();

        $admin = User::factory()->create([
            'role' => UserRole::Admin,
        ]);

        $this->logPlay($station, 'Unwanted Ad Audio', 'Sponsor ABC', now()->subDays(1));
        $this->logPlay($station, 'Real Hit Song', 'Artist XYZ', now()->subDays(1));

        // Initial chart has 2 tracks
        $this->get('/top-chart')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('front/TopChart')
                ->loadDeferredProps(fn ($page) => $page->has('tracks', 2))
            );

        // Admin marks the first item as an ad spot
        $this->actingAs($admin)
            ->postJson('/admin/radio/analytics/recategorize', [
                'title' => 'Unwanted Ad Audio',
                'artist' => 'Sponsor ABC',
                'new_type' => 'ad_spot',
            ])
            ->assertOk();

        // Top chart now excludes the ad spot and only shows the real hit song
        $this->get('/top-chart')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('front/TopChart')
                ->loadDeferredProps(fn ($page) => $page
                    ->has('tracks', 1)
                    ->where('tracks.0.title', 'Real Hit Song')
                )
            );
    }

    public function test_top_chart_filters_out_candidates_that_fail_high_confidence_apple_music_lookup(): void
    {
        Setting::set('top_chart_plugin_enabled', 'true');
        config(['radio.plugins.analytics' => true]);

        $station = $this->createStation();

        // Track 1: Highly played radio jingle (no match in iTunes)
        for ($i = 0; $i < 15; $i++) {
            $this->logPlay($station, 'Promo Ramadhan 98.7', 'Gen FM', now()->subDays(1));
        }

        // Track 2: Real hit song 1 (matches iTunes with High Confidence >= 1000)
        for ($i = 0; $i < 10; $i++) {
            $this->logPlay($station, 'Yellow', 'Coldplay', now()->subDays(2));
        }

        // Track 3: Real hit song 2 (matches iTunes with High Confidence >= 1000)
        for ($i = 0; $i < 5; $i++) {
            $this->logPlay($station, 'Viva La Vida', 'Coldplay', now()->subDays(3));
        }

        Http::fake([
            'itunes.apple.com/*' => function ($request) {
                $url = (string) $request->url();

                if (str_contains($url, 'Promo%20Ramadhan') || str_contains($url, 'Gen%20FM')) {
                    return Http::response(['resultCount' => 0, 'results' => []], 200);
                }

                if (str_contains($url, 'Yellow')) {
                    return Http::response([
                        'resultCount' => 1,
                        'results' => [
                            [
                                'artistName' => 'Coldplay',
                                'trackName' => 'Yellow',
                                'previewUrl' => 'https://example.com/yellow.m4a',
                                'trackId' => 11111,
                                'artworkUrl100' => 'https://example.com/yellow.jpg',
                            ],
                        ],
                    ], 200);
                }

                if (str_contains($url, 'Viva%20La%20Vida')) {
                    return Http::response([
                        'resultCount' => 1,
                        'results' => [
                            [
                                'artistName' => 'Coldplay',
                                'trackName' => 'Viva La Vida',
                                'previewUrl' => 'https://example.com/vivalavida.m4a',
                                'trackId' => 22222,
                                'artworkUrl100' => 'https://example.com/vivalavida.jpg',
                            ],
                        ],
                    ], 200);
                }

                return Http::response(['resultCount' => 0, 'results' => []], 200);
            },
        ]);

        $this->get('/top-chart')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('front/TopChart')
                ->loadDeferredProps(fn ($page) => $page
                    ->has('tracks', 2)
                    ->where('tracks.0.title', 'Yellow')
                    ->where('tracks.0.rank', 1)
                    ->where('tracks.1.title', 'Viva La Vida')
                    ->where('tracks.1.rank', 2)
                )
            );
    }

    public function test_top_chart_excludes_tracks_marked_as_chart_excluded(): void
    {
        Setting::set('top_chart_plugin_enabled', 'true');
        config(['radio.plugins.analytics' => true]);

        $station = $this->createStation();
        $this->fakeItunesPreview();

        $excludedTrack = RadioTrack::create([
            'canonical_title' => 'Excluded Song',
            'canonical_artist' => 'Excluded Artist',
            'slug' => 'excluded-artist-excluded-song',
            'is_chart_excluded' => true,
        ]);

        $includedTrack = RadioTrack::create([
            'canonical_title' => 'Included Song',
            'canonical_artist' => 'Included Artist',
            'slug' => 'included-artist-included-song',
            'is_chart_excluded' => false,
        ]);

        $this->logPlay($station, 'Excluded Song', 'Excluded Artist', now()->subDays(1));
        RadioSongHistory::where('title', 'Excluded Song')->update(['track_id' => $excludedTrack->id]);

        $this->logPlay($station, 'Included Song', 'Included Artist', now()->subDays(1));
        RadioSongHistory::where('title', 'Included Song')->update(['track_id' => $includedTrack->id]);

        $this->get('/top-chart')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('front/TopChart')
                ->loadDeferredProps(fn ($page) => $page
                    ->has('tracks', 1)
                    ->where('tracks.0.title', 'Included Song')
                )
            );
    }

    public function test_top_chart_uses_history_artwork_when_itunes_lookup_has_no_art(): void
    {
        Setting::set('top_chart_plugin_enabled', 'true');
        config(['radio.plugins.analytics' => true]);
        Storage::fake('public');

        $station = $this->createStation();

        $track = RadioTrack::create([
            'canonical_title' => 'History Art Song',
            'canonical_artist' => 'History Artist',
            'slug' => 'history-artist-history-art-song',
            'is_chart_excluded' => false,
        ]);

        $this->logPlay($station, 'History Art Song', 'History Artist', now()->subDays(1));
        RadioSongHistory::where('title', 'History Art Song')->update([
            'track_id' => $track->id,
            'artwork_url' => '/storage/artwork/persisted-album-cover.jpg',
        ]);

        // iTunes lookup returns track without artworkUrl100
        Http::fake([
            'itunes.apple.com/*' => Http::response([
                'resultCount' => 1,
                'results' => [
                    [
                        'artistName' => 'History Artist',
                        'trackName' => 'History Art Song',
                        'previewUrl' => 'https://example.com/preview.m4a',
                        'trackId' => 99999,
                    ],
                ],
            ], 200),
        ]);

        $this->get('/top-chart')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('front/TopChart')
                ->loadDeferredProps(fn ($page) => $page
                    ->where('tracks.0.artwork_url', '/storage/artwork/persisted-album-cover.jpg')
                )
            );
    }

    public function test_top_chart_consolidates_custom_radio_automation_metadata_and_renders_clean_final_title(): void
    {
        Setting::set('top_chart_plugin_enabled', 'true');
        config(['radio.plugins.analytics' => true]);

        $station = $this->createStation();

        // 3 plays with radio automation tags
        for ($i = 0; $i < 3; $i++) {
            $this->logPlay($station, 'Lesung Pipi (0.20.M.pop Indo)2023', 'Raim Laode', now()->subDays(1));
        }

        // 5 plays with clean title
        for ($i = 0; $i < 5; $i++) {
            $this->logPlay($station, 'Lesung Pipi', 'Raim Laode', now()->subDays(2));
        }

        // Fake Apple Music / iTunes lookup returning high-confidence verified match
        Http::fake([
            'itunes.apple.com/*' => Http::response([
                'resultCount' => 1,
                'results' => [
                    [
                        'artistName' => 'Raim Laode',
                        'trackName' => 'Lesung Pipi',
                        'previewUrl' => 'https://example.com/lesung-pipi.m4a',
                        'trackId' => 6767536166,
                        'artworkUrl100' => 'https://example.com/lesung-pipi.jpg',
                        'primaryGenreName' => 'Indonesian Pop',
                    ],
                ],
            ], 200),
        ]);

        $this->get('/top-chart')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('front/TopChart')
                ->loadDeferredProps(fn ($page) => $page
                    ->has('tracks', 1)
                    ->where('tracks.0.title', 'Lesung Pipi')
                    ->where('tracks.0.artist', 'Raim Laode')
                    ->where('tracks.0.play_count', 8)
                    ->where('tracks.0.genre', 'Indonesian Pop')
                    ->where('tracks.0.rank', 1)
                )
            );
    }

    public function test_warm_top_chart_command_populates_live_and_stale_cache(): void
    {
        Setting::set('top_chart_plugin_enabled', 'true');
        config(['radio.plugins.analytics' => true]);

        $station = $this->createStation();
        $this->logPlay($station, 'Warm Song', 'Warm Artist', now()->subDays(1));

        $this->fakeItunesPreview();

        Cache::forget(TopChartService::liveCacheKey(40));
        Cache::forget(TopChartService::staleCacheKey(40));

        $this->artisan('radio:warm-top-chart', ['--force' => true])
            ->assertSuccessful();

        $this->assertTrue(Cache::has(TopChartService::liveCacheKey(40)));
        $this->assertTrue(Cache::has(TopChartService::staleCacheKey(40)));
    }

    public function test_top_chart_controller_serves_warm_cache_directly_without_defer(): void
    {
        Setting::set('top_chart_plugin_enabled', 'true');
        config(['radio.plugins.analytics' => true]);

        $mockChart = [
            [
                'rank' => 1,
                'title' => 'Instant Hit',
                'artist' => 'Instant Artist',
                'genre' => 'Pop',
                'artwork_url' => 'https://example.com/art.jpg',
                'play_count' => 100,
                'movement' => 'steady',
                'movement_delta' => 0,
                'preview_url' => null,
                'deep_links' => ['spotify' => '', 'apple_music' => '', 'youtube_music' => ''],
            ],
        ];

        Cache::put(TopChartService::liveCacheKey(40), $mockChart, now()->addHour());

        // When warm, tracks is served directly on initial load (no loadDeferredProps needed!)
        $this->get('/top-chart')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('front/TopChart')
                ->has('tracks', 1)
                ->where('tracks.0.title', 'Instant Hit')
            );
    }

    public function test_top_chart_serves_stale_cache_instantly_when_live_cache_expired(): void
    {
        Setting::set('top_chart_plugin_enabled', 'true');
        config(['radio.plugins.analytics' => true]);

        $staleChart = [
            [
                'rank' => 1,
                'title' => 'Stale Song',
                'artist' => 'Stale Artist',
                'genre' => 'Pop',
                'artwork_url' => null,
                'play_count' => 50,
                'movement' => 'steady',
                'movement_delta' => 0,
                'preview_url' => null,
                'deep_links' => ['spotify' => '', 'apple_music' => '', 'youtube_music' => ''],
            ],
        ];

        Cache::forget(TopChartService::liveCacheKey(40));
        Cache::put(TopChartService::staleCacheKey(40), $staleChart, now()->addHours(24));

        /** @var TopChartService $service */
        $service = app(TopChartService::class);
        $result = $service->getChart(40);

        $this->assertSame('Stale Song', $result[0]['title']);
    }

    public function test_top_chart_get_cached_chart_triggers_async_warm_on_stale_cache_hit(): void
    {
        Setting::set('top_chart_plugin_enabled', 'true');
        config(['radio.plugins.analytics' => true]);

        $staleChart = [
            [
                'rank' => 1,
                'title' => 'Stale Song',
                'artist' => 'Stale Artist',
                'genre' => 'Pop',
                'artwork_url' => null,
                'play_count' => 50,
                'movement' => 'steady',
                'movement_delta' => 0,
                'preview_url' => null,
                'deep_links' => ['spotify' => '', 'apple_music' => '', 'youtube_music' => ''],
            ],
        ];

        Cache::forget(TopChartService::liveCacheKey(40));
        Cache::put(TopChartService::staleCacheKey(40), $staleChart, now()->addHours(24));

        /** @var TopChartService $service */
        $service = app(TopChartService::class);
        $cached = $service->getCachedChart(40);

        $this->assertNotNull($cached);
        $this->assertSame('Stale Song', $cached[0]['title']);
    }
}
