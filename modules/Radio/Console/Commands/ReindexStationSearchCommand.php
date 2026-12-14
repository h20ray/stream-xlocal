<?php

namespace Modules\Radio\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Services\StationSearchService;

class ReindexStationSearchCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'radio:reindex-search';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Rebuild denormalized search_text for all radio stations and flush search cache';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $updated = 0;

        RadioStation::withTrashed()
            ->with('network')
            ->chunkById(200, function ($stations) use (&$updated): void {
                foreach ($stations as $station) {
                    DB::table('radio_stations')
                        ->where('id', $station->id)
                        ->update([
                            'search_text' => StationSearchService::buildSearchText($station),
                        ]);
                    $updated++;
                }
            });

        StationSearchService::flushIndexCache();

        $this->info("Reindexed search_text for {$updated} station(s) and flushed search cache.");

        return self::SUCCESS;
    }
}
