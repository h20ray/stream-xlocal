<?php

namespace Modules\Radio\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Modules\Radio\Models\RadioStation;

class FetchMetadataJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Query published stations only
        $stations = RadioStation::where('status', 'published')->get();

        foreach ($stations as $station) {
            FetchStationMetadataJob::dispatch($station);
        }
    }
}
