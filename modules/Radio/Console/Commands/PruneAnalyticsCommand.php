<?php

namespace Modules\Radio\Console\Commands;

use Illuminate\Console\Command;
use Modules\Radio\Models\RadioStationAnalytics;

class PruneAnalyticsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'radio:prune-analytics {--days=90 : Number of days of analytics snapshot logs to retain}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Prune old raw listener count snapshot logs beyond the retention window';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $days = (int) $this->option('days');
        $cutoff = now()->subDays($days);

        $this->info("Pruning radio station analytics recorded before {$cutoff->toDateTimeString()}...");

        $deleted = RadioStationAnalytics::where('recorded_at', '<', $cutoff)->delete();

        $this->info("Successfully pruned {$deleted} old analytics log entries.");

        return self::SUCCESS;
    }
}
