<?php

namespace Modules\Radio\Console\Commands;

use Illuminate\Console\Command;
use Modules\Radio\Services\Analytics\TopChartService;

class WarmTopChartCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'radio:warm-top-chart {--limit=40 : Number of chart items to warm} {--force : Rebuild chart even if live cache is still warm}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Proactively rebuild and warm the Top Chart cache in the background';

    /**
     * Execute the console command.
     */
    public function handle(TopChartService $topChartService): int
    {
        if (! TopChartService::isAvailable()) {
            $this->warn('Top Chart plugin is currently disabled. Skipping cache warming.');

            return self::SUCCESS;
        }

        $limit = max(1, (int) $this->option('limit'));
        $force = (bool) $this->option('force');

        $this->info("Warming Top Chart cache (limit: {$limit}, force: ".($force ? 'yes' : 'no').')...');

        $start = microtime(true);
        $chart = $topChartService->warmCache($limit, $force);
        $duration = (int) round((microtime(true) - $start) * 1000);

        $count = count($chart);
        $this->info("Top Chart cache warmed successfully: {$count} tracks cached in {$duration}ms.");

        return self::SUCCESS;
    }
}
