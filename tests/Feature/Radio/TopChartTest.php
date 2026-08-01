<?php

namespace Tests\Feature\Radio;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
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

        // Avoid real network calls to iTunes when the chart resolves previews.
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
        $this->logPlay($station, 'Fresh Track', 'New Artist', now()->subDays(1));

        $this->get('/top-chart')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('tracks.0.movement', 'new'));
    }

    public function test_top_chart_computes_upward_movement_against_previous_week(): void
    {
        Setting::set('top_chart_plugin_enabled', 'true');
        config(['radio.plugins.analytics' => true]);

        $station = $this->createStation();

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
