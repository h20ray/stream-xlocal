<?php

namespace Tests\Feature\Radio;

use App\Models\Setting;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Radio\Models\RadioSongHistory;
use Modules\Radio\Models\RadioStation;
use Tests\TestCase;

class MetadataHarvesterReportTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected RadioStation $station;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->admin = User::factory()->create([
            'role' => UserRole::Admin,
        ]);

        $this->station = RadioStation::create([
            'provider' => 'azuracast',
            'name' => 'Test Hits FM',
            'slug' => 'test-hits-fm',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
        ]);
    }

    public function test_harvester_report_endpoint_returns_aggregates_and_station_status(): void
    {
        Setting::set('auto_probe_plugin_enabled', 'true');
        Setting::set('auto_probe_scope_ids', json_encode([$this->station->id]));
        Setting::set('auto_harvester_last_run_at', now()->toIso8601String());

        RadioSongHistory::create([
            'station_id' => $this->station->id,
            'content_type' => 'song',
            'title' => 'Viva La Vida',
            'artist' => 'Coldplay',
            'listeners_count' => 1200,
            'played_at' => now(),
        ]);

        // A repeated (title, artist) pair must not inflate the unique count.
        RadioSongHistory::create([
            'station_id' => $this->station->id,
            'content_type' => 'song',
            'title' => 'Viva La Vida',
            'artist' => 'Coldplay',
            'listeners_count' => 1210,
            'played_at' => now()->addMinute(),
        ]);

        $response = $this->actingAs($this->admin)
            ->getJson(route('admin.radio.plugins.auto-harvester.report'));

        $response->assertOk()
            ->assertJsonStructure([
                'overview' => [
                    'total_harvests',
                    'unique_tracks',
                    'monitored_stations_count',
                    'total_published_stations',
                    'last_run_at',
                    'cron_status',
                ],
                'stations' => [
                    '*' => [
                        'id',
                        'name',
                        'slug',
                        'logo_url',
                        'health_status',
                        'last_metadata_sync',
                        'is_in_scope',
                        'total_harvests',
                        'current_song' => [
                            'title',
                            'artist',
                            'listeners',
                            'artwork_url',
                            'updated_at',
                        ],
                    ],
                ],
                'recent_logs' => [
                    'data',
                    'current_page',
                    'last_page',
                    'total',
                ],
            ]);

        $this->assertEquals(2, $response->json('overview.total_harvests'));
        $this->assertEquals(1, $response->json('overview.unique_tracks'));
        $this->assertEquals('healthy', $response->json('overview.cron_status'));
    }

    public function test_harvester_report_allows_searching_and_filtering_logs(): void
    {
        Setting::set('auto_probe_scope_ids', json_encode([$this->station->id]));

        RadioSongHistory::create([
            'station_id' => $this->station->id,
            'content_type' => 'song',
            'title' => 'Bohemian Rhapsody',
            'artist' => 'Queen',
            'listeners_count' => 850,
            'played_at' => now(),
        ]);

        RadioSongHistory::create([
            'station_id' => $this->station->id,
            'content_type' => 'song',
            'title' => 'Yellow',
            'artist' => 'Coldplay',
            'listeners_count' => 900,
            'played_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)
            ->getJson(route('admin.radio.plugins.auto-harvester.report', ['search' => 'Queen']));

        $response->assertOk();
        $logs = $response->json('recent_logs.data');
        $this->assertCount(1, $logs);
        $this->assertEquals('Bohemian Rhapsody', $logs[0]['title']);
    }
}
