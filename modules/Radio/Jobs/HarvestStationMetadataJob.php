<?php

namespace Modules\Radio\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Modules\Radio\Models\RadioHarvesterLog;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Services\MetadataService;

class HarvestStationMetadataJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of seconds the job's unique lock should be held.
     */
    public int $uniqueFor = 60;

    /**
     * The number of seconds the job can run before timing out.
     */
    public int $timeout = 10;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 1;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public RadioStation $station
    ) {}

    /**
     * The unique ID of the job.
     */
    public function uniqueId(): string
    {
        return 'harvest_station_'.$this->station->id;
    }

    /**
     * Execute the job.
     */
    public function handle(MetadataService $service): void
    {
        $service->sync($this->station);
    }

    /**
     * Handle job failure.
     */
    public function failed(\Throwable $exception): void
    {
        try {
            RadioHarvesterLog::create([
                'station_id' => $this->station->id,
                'status' => 'failed',
                'message' => 'Job execution failed: '.$exception->getMessage(),
            ]);
        } catch (\Throwable $e) {
            // fail-silent
        }
    }
}
