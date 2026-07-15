<?php

namespace Modules\Radio\Services;

use Carbon\Carbon;
use Modules\Radio\Contracts\ProviderContract;
use Modules\Radio\Events\StationHealthUpdated;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Models\RadioStationHealthLog;

class HealthService
{
    public function __construct(
        protected ProviderContract $provider
    ) {}

    /**
     * Perform health check on a station.
     */
    public function check(RadioStation $station): RadioStationHealthLog
    {
        $healthInfo = $this->provider->fetchHealth(
            $station->api_base_url ?? $station->stream_url,
            $station->station_identifier ?? '',
            $station->stream_url
        );

        // Update station health status
        $station->update([
            'health_status' => $healthInfo->status,
            'last_health_check' => Carbon::now(),
        ]);

        // Create log record
        $log = RadioStationHealthLog::create([
            'station_id' => $station->id,
            'status' => $healthInfo->status,
            'message' => $healthInfo->message,
            'is_stream_up' => $healthInfo->isStreamUp,
            'is_api_up' => $healthInfo->isApiUp,
            'health_score' => $healthInfo->score,
            'checked_at' => Carbon::now(),
        ]);

        // Dispatch health updated event
        event(new StationHealthUpdated($station, $log, $healthInfo->score));

        return $log;
    }
}
