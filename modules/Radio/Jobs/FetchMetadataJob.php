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
        // Query published stations with eager loaded active promotions and metadata cache
        $stations = RadioStation::where('status', 'published')
            ->with(['activePromotions', 'metadataCache'])
            ->get();

        foreach ($stations as $station) {
            $isPromoted = $station->activePromotions->isNotEmpty();
            $hasListeners = ($station->metadataCache?->listeners ?? 0) > 0;
            $lastSync = $station->last_metadata_sync;
            $isIdle = ! $isPromoted && ! $hasListeners && $lastSync && $lastSync->diffInMinutes(now()) < 5;

            // Skip polling idle stations that were already synced within 5 minutes
            if ($isIdle) {
                continue;
            }

            FetchStationMetadataJob::dispatch($station);
        }
    }
}
