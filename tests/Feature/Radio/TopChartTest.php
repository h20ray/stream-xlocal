<?php

namespace Tests\Feature\Radio;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Modules\Radio\Models\RadioSongHistory;
use Modules\Radio\Models\RadioStation;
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
                ->has('tracks', 2)
                ->where('tracks.0.title', 'Popular Song')
                ->where('tracks.0.play_count', 3)
                ->where('tracks.0.rank', 1)
                ->where('tracks.1.title', 'Second Song')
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
            ->assertInertia(fn ($page) => $page->where('tracks.0.movement', 'new'));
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
                ->where('tracks.0.artist', 'The Lantis, Kunto Aji')
                ->where('tracks.0.preview_url', 'https://example.com/preview.m4a')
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
                ->where('tracks.0.artwork_url', '/storage/artwork/'.md5('https://example.com/cover/600x600bb.jpg').'.jpg')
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
                ->where('tracks.0.artwork_url', '/storage/brand/icon.png')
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
                ->where('tracks.0.title', 'Climber')
                ->where('tracks.0.movement', 'up')
                ->where('tracks.1.title', 'Faller')
                ->where('tracks.1.movement', 'down')
            );
    }
}
