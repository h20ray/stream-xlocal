<?php

namespace Modules\Radio\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Services\MetadataService;

class FetchStationMetadataJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public RadioStation $station
    ) {}

    /**
     * Execute the job.
     */
    public function handle(MetadataService $service): void
    {
        $service->sync($this->station);
    }
}
