<?php

namespace Tests\Feature\Radio;

use App\Models\Setting;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Modules\Radio\DTO\MetadataInfo;
use Modules\Radio\Jobs\HarvestStationMetadataJob;
use Modules\Radio\Models\RadioHarvesterLog;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Services\Analytics\MetadataPipeline;
use Modules\Radio\Services\Artwork\ArtworkResolverManager;
use Modules\Radio\Services\Artwork\ArtworkStorageService;
use Modules\Radio\Services\IcyMetadataExtractor;
use Modules\Radio\Services\Lyrics\LyricsService;
use Modules\Radio\Services\MetadataService;
use Modules\Radio\Services\ProviderManager;
use Modules\Radio\Services\UrlSafetyGuard;
use Tests\TestCase;

class MetadataHarvesterTest extends TestCase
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
            'name' => 'Hits FM',
            'slug' => 'hits-fm',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
        ]);
    }

    public function test_harvest_metadata_command_dispatches_jobs_for_published_stations(): void
    {
        Queue::fake();

        Setting::set('auto_probe_plugin_enabled', 'true');
        Setting::set('auto_probe_scope_ids', json_encode([$this->station->id]));

        $this->artisan('radio:harvest-metadata')
            ->assertExitCode(0);

        Queue::assertPushed(HarvestStationMetadataJob::class, function ($job) {
            return $job->station->id === $this->station->id;
        });
    }

    public function test_harvest_metadata_skips_when_no_stations_selected(): void
    {
        Queue::fake();

        Setting::set('auto_probe_plugin_enabled', 'true');
        Setting::set('auto_probe_scope_ids', '[]');

        $this->artisan('radio:harvest-metadata')
            ->assertExitCode(0);

        Queue::assertNothingPushed();
    }

    public function test_harvest_metadata_skips_when_plugin_disabled(): void
    {
        Queue::fake();

        Setting::set('auto_probe_plugin_enabled', 'false');
        Setting::set('auto_probe_scope_ids', json_encode([$this->station->id]));

        $this->artisan('radio:harvest-metadata')
            ->assertExitCode(0);

        Queue::assertNothingPushed();
        $this->assertNotNull(Setting::get('auto_harvester_last_run_at'));
    }

    public function test_harvest_metadata_skips_when_interval_not_elapsed(): void
    {
        Queue::fake();

        Setting::set('auto_probe_plugin_enabled', 'true');
        Setting::set('auto_probe_scope_ids', json_encode([$this->station->id]));
        Setting::set('auto_probe_interval', '5m');
        Setting::set('auto_harvester_last_dispatch_at', now()->subMinute()->toIso8601String());

        $this->artisan('radio:harvest-metadata')
            ->assertExitCode(0);

        Queue::assertNothingPushed();
    }

    public function test_harvest_metadata_dispatches_when_interval_elapsed(): void
    {
        Queue::fake();

        Setting::set('auto_probe_plugin_enabled', 'true');
        Setting::set('auto_probe_scope_ids', json_encode([$this->station->id]));
        Setting::set('auto_probe_interval', '5m');
        Setting::set('auto_harvester_last_dispatch_at', now()->subMinutes(5)->toIso8601String());

        $this->artisan('radio:harvest-metadata')
            ->assertExitCode(0);

        Queue::assertPushed(HarvestStationMetadataJob::class);

        // A real dispatch advances the gate timestamp so the interval is measured from this run.
        $this->assertNotNull(Setting::get('auto_harvester_last_dispatch_at'));
    }

    public function test_force_option_bypasses_interval_and_disabled_plugin(): void
    {
        Queue::fake();

        Setting::set('auto_probe_plugin_enabled', 'false');
        Setting::set('auto_probe_scope_ids', json_encode([$this->station->id]));
        Setting::set('auto_probe_interval', '5m');
        Setting::set('auto_harvester_last_dispatch_at', now()->subMinute()->toIso8601String());

        $this->artisan('radio:harvest-metadata', ['--force' => true])
            ->assertExitCode(0);

        Queue::assertPushed(HarvestStationMetadataJob::class);
    }

    public function test_skipped_interval_tick_updates_heartbeat_but_not_dispatch_timestamp(): void
    {
        Queue::fake();

        Setting::set('auto_probe_plugin_enabled', 'true');
        Setting::set('auto_probe_scope_ids', json_encode([$this->station->id]));
        Setting::set('auto_probe_interval', '5m');
        $lastDispatch = now()->subMinutes(4);
        Setting::set('auto_harvester_last_dispatch_at', $lastDispatch->toIso8601String());

        $this->artisan('radio:harvest-metadata')
            ->assertExitCode(0);

        Queue::assertNothingPushed();

        // Heartbeat refreshes every tick so cron health stays green...
        $this->assertNotNull(Setting::get('auto_harvester_last_run_at'));
        // ...but the dispatch gate timestamp must not move, or the interval would never elapse.
        $this->assertEquals($lastDispatch->toIso8601String(), Setting::get('auto_harvester_last_dispatch_at'));
    }

    public function test_admin_can_update_auto_harvester_settings(): void
    {
        $response = $this->actingAs($this->admin)
            ->post('/admin/radio/plugins/auto-harvester/settings', [
                'interval' => '5m',
                'scope_ids' => [$this->station->id],
            ]);

        $response->assertRedirect();

        $this->assertEquals('5m', Setting::get('auto_probe_interval'));
        $this->assertEquals(json_encode([$this->station->id]), Setting::get('auto_probe_scope_ids'));
    }

    public function test_admin_can_search_harvester_stations(): void
    {
        $response = $this->actingAs($this->admin)
            ->get('/admin/radio/plugins/auto-harvester/stations?search=hit');

        $response->assertOk()
            ->assertJsonPath('stations.0.name', 'Hits FM');

        $empty = $this->actingAs($this->admin)
            ->get('/admin/radio/plugins/auto-harvester/stations?search=zzzz');

        $empty->assertOk()
            ->assertJsonPath('stations', []);

        // LIKE wildcards are escaped: a "%" search matches literally and does
        // not expand into a full-table pattern scan.
        $literal = $this->actingAs($this->admin)
            ->get('/admin/radio/plugins/auto-harvester/stations?search=%25');

        $literal->assertOk()
            ->assertJsonPath('stations', []);
    }

    public function test_admin_can_trigger_manual_metadata_harvest(): void
    {
        Queue::fake();

        Setting::set('auto_probe_scope_ids', json_encode([$this->station->id]));

        $response = $this->actingAs($this->admin)
            ->post('/admin/radio/plugins/auto-harvester/trigger');

        $response->assertRedirect();

        Queue::assertPushed(HarvestStationMetadataJob::class);
    }

    public function test_harvest_metadata_logs_skip_event_on_offline_health_backoff(): void
    {
        Queue::fake();

        $this->station->update([
            'health_status' => 'offline',
            'last_metadata_sync' => now()->subMinutes(2),
        ]);

        Setting::set('auto_probe_plugin_enabled', 'true');
        Setting::set('auto_probe_scope_ids', json_encode([$this->station->id]));

        $this->artisan('radio:harvest-metadata')
            ->assertExitCode(0);

        Queue::assertNothingPushed();

        $this->assertDatabaseHas('radio_harvester_logs', [
            'station_id' => $this->station->id,
            'status' => 'skipped',
        ]);
    }

    public function test_job_failed_handler_creates_harvester_log(): void
    {
        $job = new HarvestStationMetadataJob($this->station);
        $job->failed(new \RuntimeException('Connection timed out'));

        $this->assertDatabaseHas('radio_harvester_logs', [
            'station_id' => $this->station->id,
            'status' => 'failed',
            'message' => 'Job execution failed: Connection timed out',
        ]);
    }

    public function test_harvester_report_endpoint_returns_harvester_logs(): void
    {
        RadioHarvesterLog::create([
            'station_id' => $this->station->id,
            'status' => 'success',
            'message' => 'Synced Hits — Artist',
            'title' => 'Hits',
            'artist' => 'Artist',
            'listeners' => 12,
            'response_ms' => 45,
        ]);

        $response = $this->actingAs($this->admin)
            ->get('/admin/radio/plugins/auto-harvester/report');

        $response->assertOk()
            ->assertJsonPath('overview.total_harvests', 1)
            ->assertJsonPath('recent_logs.data.0.status', 'success')
            ->assertJsonPath('recent_logs.data.0.title', 'Hits');
    }

    public function test_opportunistic_harvest_triggers_command_when_due(): void
    {
        Queue::fake();

        Setting::set('auto_probe_plugin_enabled', 'true');
        Setting::set('auto_probe_scope_ids', json_encode([$this->station->id]));
        Setting::set('auto_harvester_last_dispatch_at', now()->subMinutes(10)->toIso8601String());

        $service = $this->opportunisticHarvestService();

        $service->syncIfStale($this->station);

        // The opportunistic trigger runs the harvest command, which dispatches a job.
        Queue::assertPushed(HarvestStationMetadataJob::class);
    }

    public function test_opportunistic_harvest_is_globally_throttled_to_once_per_minute(): void
    {
        Queue::fake();

        Setting::set('auto_probe_plugin_enabled', 'true');
        Setting::set('auto_probe_scope_ids', json_encode([$this->station->id]));
        Setting::set('auto_harvester_last_dispatch_at', now()->subMinutes(10)->toIso8601String());

        $service = $this->opportunisticHarvestService();

        // First stale sync dispatches a harvest...
        $service->syncIfStale($this->station);
        Queue::assertPushed(HarvestStationMetadataJob::class, 1);

        // ...a second stale sync within the 60s throttle window must not.
        $service->syncIfStale($this->station);
        Queue::assertPushed(HarvestStationMetadataJob::class, 1);
    }

    public function test_opportunistic_harvest_skips_when_harvest_not_due(): void
    {
        Queue::fake();

        Setting::set('auto_probe_plugin_enabled', 'true');
        Setting::set('auto_probe_scope_ids', json_encode([$this->station->id]));
        // Harvest ran a minute ago — below the ~115s opportunistic gate.
        Setting::set('auto_harvester_last_dispatch_at', now()->subMinute()->toIso8601String());

        $service = $this->opportunisticHarvestService();

        $service->syncIfStale($this->station);

        Queue::assertNothingPushed();
    }

    public function test_opportunistic_harvest_skips_when_no_stations_in_scope(): void
    {
        Queue::fake();

        Setting::set('auto_probe_plugin_enabled', 'true');
        Setting::set('auto_probe_scope_ids', '[]');

        $service = $this->opportunisticHarvestService();

        $service->syncIfStale($this->station);

        Queue::assertNothingPushed();
    }

    /**
     * A MetadataService whose sync() is stubbed to a no-op so the
     * opportunistic-harvest trigger can be exercised without real network IO.
     */
    protected function opportunisticHarvestService(): MetadataService
    {
        $mock = $this->getMockBuilder(MetadataService::class)
            ->setConstructorArgs([
                app(ProviderManager::class),
                app(ArtworkResolverManager::class),
                app(LyricsService::class),
                app(IcyMetadataExtractor::class),
                app(MetadataPipeline::class),
                app(ArtworkStorageService::class),
                app(UrlSafetyGuard::class),
            ])
            ->onlyMethods(['sync'])
            ->getMock();

        $mock->method('sync')->willReturn(null);

        return $mock;
    }

    public function test_success_harvester_logs_are_throttled_to_one_per_five_minutes(): void
    {
        // The auto artwork path (station has no artworkUrl) triggers the iTunes
        // resolver inside processMetadataUpdate — fake the catalog so the test
        // performs no real network IO.
        Http::fake(['itunes.apple.com/*' => Http::response(['resultCount' => 0, 'results' => []], 200)]);

        $service = app(MetadataService::class);

        $service->processMetadataUpdate($this->station, new MetadataInfo(
            title: 'Same Song',
            artist: 'Same Artist',
            listeners: 5,
        ));

        $service->processMetadataUpdate($this->station, new MetadataInfo(
            title: 'Same Song',
            artist: 'Same Artist',
            listeners: 6,
        ));

        $this->assertSame(1, RadioHarvesterLog::where('station_id', $this->station->id)
            ->where('status', 'success')
            ->count());
    }
}
