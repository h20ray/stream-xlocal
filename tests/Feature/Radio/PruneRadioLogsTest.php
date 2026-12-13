<?php

namespace Tests\Feature\Radio;

use Carbon\CarbonInterface;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Radio\Models\RadioHarvesterLog;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Models\RadioStationAnalytics;
use Modules\Radio\Models\RadioStationHealthLog;
use Tests\TestCase;

class PruneRadioLogsTest extends TestCase
{
    use RefreshDatabase;

    private RadioStation $station;

    protected function setUp(): void
    {
        parent::setUp();

        $this->station = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Prune Test',
            'slug' => 'prune-test',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://example.com/stream.mp3',
        ]);
    }

    public function test_model_prune_removes_only_rows_older_than_each_retention_window(): void
    {
        Carbon::setTestNow('2026-12-14 12:00:00');

        $this->insertHealthLog(now()->subDays(RadioStationHealthLog::RETENTION_DAYS)->subMinute());
        $this->insertHealthLog(now()->subDays(RadioStationHealthLog::RETENTION_DAYS)->addMinute());

        $this->insertHarvesterLog(now()->subDays(RadioHarvesterLog::RETENTION_DAYS)->subMinute());
        $this->insertHarvesterLog(now()->subDays(RadioHarvesterLog::RETENTION_DAYS)->addMinute());

        $this->insertAnalytics(now()->subDays(RadioStationAnalytics::RETENTION_DAYS)->subMinute());
        $this->insertAnalytics(now()->subDays(RadioStationAnalytics::RETENTION_DAYS)->addMinute());
        $this->insertAnalytics(now()->subDays(30));

        $this->artisan('model:prune', ['--model' => [
            RadioStationHealthLog::class,
            RadioHarvesterLog::class,
            RadioStationAnalytics::class,
        ]])->assertExitCode(0);

        $this->assertSame(1, RadioStationHealthLog::count());
        $this->assertSame(1, RadioHarvesterLog::count());
        $this->assertSame(2, RadioStationAnalytics::count());

        $this->assertTrue(RadioStationHealthLog::first()->checked_at->greaterThan(now()->subDays(7)));
        $this->assertTrue(RadioHarvesterLog::first()->created_at->greaterThan(now()->subDays(7)));
        $this->assertSame(0, RadioStationAnalytics::where('recorded_at', '<', now()->subDays(90))->count());
    }

    public function test_model_prune_is_scheduled_daily_for_radio_log_models(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event): bool => str_contains((string) $event->command, 'model:prune'));

        $this->assertNotNull($event, 'model:prune must be scheduled.');
        $this->assertSame('0 0 * * *', $event->expression);

        foreach (['RadioStationHealthLog', 'RadioHarvesterLog', 'RadioStationAnalytics'] as $model) {
            $this->assertStringContainsString($model, (string) $event->command);
        }
    }

    private function insertHealthLog(CarbonInterface $checkedAt): void
    {
        DB::table('radio_station_health_logs')->insert([
            'station_id' => $this->station->id,
            'status' => 'healthy',
            'checked_at' => $checkedAt,
        ]);
    }

    private function insertHarvesterLog(CarbonInterface $createdAt): void
    {
        DB::table('radio_harvester_logs')->insert([
            'station_id' => $this->station->id,
            'status' => 'success',
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);
    }

    private function insertAnalytics(CarbonInterface $recordedAt): void
    {
        DB::table('radio_station_analytics')->insert([
            'station_id' => $this->station->id,
            'listeners_count' => 10,
            'recorded_at' => $recordedAt,
        ]);
    }
}
