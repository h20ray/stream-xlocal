<?php

namespace Modules\Radio\Console\Commands;

use App\Models\Setting;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Modules\Radio\Jobs\HarvestStationMetadataJob;
use Modules\Radio\Models\RadioHarvesterLog;
use Modules\Radio\Models\RadioStation;

class HarvestMetadataCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'radio:harvest-metadata {--force : Run harvest ignoring disabled plugin, interval, and health backoff filters}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Headless background harvester for radio metadata and Top 40 analytics';

    /**
     * Interval settings to their elapsed minute threshold.
     *
     * @var array<string, int>
     */
    protected array $intervalMinutes = [
        '1m' => 1,
        '2m' => 2,
        '5m' => 5,
    ];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $force = (bool) $this->option('force');

        // Prune probe log history older than 30 days so the table stays bounded.
        try {
            RadioHarvesterLog::where('created_at', '<', now()->subDays(30))->delete();
        } catch (\Throwable $e) {
            // fail-silent for pruning error
        }

        // Record scheduler heartbeat immediately so cron health status reflects active scheduler executions,
        // regardless of whether this tick actually harvests (plugin disabled or interval not elapsed yet).
        Setting::set('auto_harvester_last_run_at', now()->toIso8601String());

        $enabled = Setting::get('auto_probe_plugin_enabled', 'true') === 'true';
        if (! $enabled && ! $force) {
            $this->info('Radio Metadata Harvester plugin is currently disabled in settings.');

            return self::SUCCESS;
        }

        $isDue = $force || $this->isIntervalDue();

        if (! $isDue) {
            $this->info('Harvester interval has not elapsed yet; skipping this run.');

            return self::SUCCESS;
        }

        $scopeIds = json_decode((string) Setting::get('auto_probe_scope_ids', '[]'), true) ?: [];

        if ($scopeIds === []) {
            $this->info('No stations selected in harvester scope; skipping.');

            return self::SUCCESS;
        }

        $stations = RadioStation::where('status', 'published')
            ->whereIn('id', $scopeIds)
            ->get();

        $dispatched = 0;

        foreach ($stations as $station) {
            $lastSync = $station->last_metadata_sync;

            // Health Backoff: skip offline stations that were synced within 15 minutes unless --force
            if (! $force && $station->health_status === 'offline' && $lastSync && $lastSync->diffInMinutes(now()) < 15) {
                try {
                    RadioHarvesterLog::create([
                        'station_id' => $station->id,
                        'status' => 'skipped',
                        'message' => 'Skipped harvest probe: offline health backoff (< 15 min since last sync)',
                    ]);
                } catch (\Throwable $e) {
                    // fail-silent
                }

                continue;
            }

            // `--force` only bypasses the disabled-plugin/interval/health gates —
            // it must NOT force synchronous dispatch. The manual web trigger
            // (StationHarvesterController::triggerManualHarvest) calls this
            // command from an HTTP request; forcing dispatchSync there would run
            // every station's metadata probe inline and block the admin request
            // for the whole sweep. Dispatch mode is decided purely by the queue
            // driver: a real worker gets async delayed jobs, a sync queue (no
            // worker) runs each job inline.
            if (config('queue.default') === 'sync') {
                HarvestStationMetadataJob::dispatchSync($station);
            } else {
                // Distribute network load across worker queue execution window (0 to 45 seconds jitter)
                $jitterSeconds = rand(0, 45);
                HarvestStationMetadataJob::dispatch($station)->delay(now()->addSeconds($jitterSeconds));
            }
            $dispatched++;
        }

        // Record the last actual dispatch for interval gating; distinct from the
        // heartbeat (auto_harvester_last_run_at) so skipped ticks cannot delay
        // the next harvest.
        Setting::set('auto_harvester_last_dispatch_at', now()->toIso8601String());

        $this->info("Station Metadata Harvester dispatched jobs for {$dispatched} radio stations.");

        return self::SUCCESS;
    }

    /**
     * Determine whether enough time has passed since the last actual dispatch.
     *
     * The scheduler runs this command every minute; the configured interval
     * (1m/2m/5m) decides how many minutes must elapse between dispatches. The
     * gate reads the last dispatch timestamp (not the heartbeat) so a skipped
     * tick never delays the next harvest.
     */
    protected function isIntervalDue(): bool
    {
        $interval = Setting::get('auto_probe_interval', '2m');
        $minInterval = $this->intervalMinutes[$interval] ?? 2;

        $lastRunStr = Setting::get('auto_harvester_last_dispatch_at');
        if (! $lastRunStr) {
            return true;
        }

        $lastRun = Carbon::parse($lastRunStr);

        // Use exact second calculation with 5s grace margin to avoid minute truncation drift
        return $lastRun->diffInSeconds(now()) >= (($minInterval * 60) - 5);
    }
}
