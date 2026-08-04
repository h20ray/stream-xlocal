<?php

namespace Tests\Feature\Radio;

use App\Models\Setting;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Modules\Radio\Jobs\HarvestStationMetadataJob;
use Modules\Radio\Models\RadioStation;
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
}
