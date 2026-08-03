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
        Setting::set('auto_probe_scope', 'all');

        $this->artisan('radio:harvest-metadata')
            ->assertExitCode(0);

        Queue::assertPushed(HarvestStationMetadataJob::class, function ($job) {
            return $job->station->id === $this->station->id;
        });
    }

    public function test_harvest_metadata_skips_when_plugin_disabled(): void
    {
        Queue::fake();

        Setting::set('auto_probe_plugin_enabled', 'false');

        $this->artisan('radio:harvest-metadata')
            ->assertExitCode(0);

        Queue::assertNothingPushed();
    }

    public function test_harvest_metadata_skips_when_interval_not_elapsed(): void
    {
        Queue::fake();

        Setting::set('auto_probe_plugin_enabled', 'true');
        Setting::set('auto_probe_interval', '5m');
        Setting::set('auto_harvester_last_run_at', now()->subMinute()->toIso8601String());

        $this->artisan('radio:harvest-metadata')
            ->assertExitCode(0);

        Queue::assertNothingPushed();
    }

    public function test_harvest_metadata_dispatches_when_interval_elapsed(): void
    {
        Queue::fake();

        Setting::set('auto_probe_plugin_enabled', 'true');
        Setting::set('auto_probe_interval', '5m');
        Setting::set('auto_harvester_last_run_at', now()->subMinutes(5)->toIso8601String());

        $this->artisan('radio:harvest-metadata')
            ->assertExitCode(0);

        Queue::assertPushed(HarvestStationMetadataJob::class);
    }

    public function test_force_option_bypasses_interval_and_disabled_plugin(): void
    {
        Queue::fake();

        Setting::set('auto_probe_plugin_enabled', 'false');
        Setting::set('auto_probe_interval', '5m');
        Setting::set('auto_harvester_last_run_at', now()->subMinute()->toIso8601String());

        $this->artisan('radio:harvest-metadata', ['--force' => true])
            ->assertExitCode(0);

        Queue::assertPushed(HarvestStationMetadataJob::class);
    }

    public function test_admin_can_update_auto_harvester_settings(): void
    {
        $response = $this->actingAs($this->admin)
            ->post('/admin/radio/plugins/auto-harvester/settings', [
                'interval' => '5m',
                'scope' => 'promoted_only',
            ]);

        $response->assertRedirect();

        $this->assertEquals('5m', Setting::get('auto_probe_interval'));
        $this->assertEquals('promoted_only', Setting::get('auto_probe_scope'));
    }

    public function test_admin_can_trigger_manual_metadata_harvest(): void
    {
        Queue::fake();

        $response = $this->actingAs($this->admin)
            ->post('/admin/radio/plugins/auto-harvester/trigger');

        $response->assertRedirect();

        Queue::assertPushed(HarvestStationMetadataJob::class);
    }
}
