<?php

namespace Modules\Radio\Services;

use App\Models\User;
use App\UserRole;
use Carbon\Carbon;
use Illuminate\Support\Facades\Notification;
use Modules\Radio\Events\StationHealthUpdated;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Models\RadioStationHealthLog;
use Modules\Radio\Notifications\StationOfflineNotification;

class HealthService
{
    public function __construct(
        protected ProviderManager $providerManager
    ) {}

    public function check(RadioStation $station): RadioStationHealthLog
    {
        $previousStatus = $station->health_status;
        $startTime = microtime(true);

        $provider = $this->providerManager->driver($station->provider);
        $healthInfo = $provider->fetchHealth(
            $station->api_base_url ?? $station->stream_url,
            $station->station_identifier ?? '',
            $station->stream_url
        );

        $latencyMs = (int) ((microtime(true) - $startTime) * 1000);

        // Update station health status without bumping updated_at
        $station->timestamps = false;
        $station->update([
            'health_status' => $healthInfo->status,
            'last_health_check' => Carbon::now(),
        ]);
        $station->timestamps = true;

        // Create log record
        $log = RadioStationHealthLog::create([
            'station_id' => $station->id,
            'status' => $healthInfo->status,
            'message' => $healthInfo->message,
            'is_stream_up' => $healthInfo->isStreamUp,
            'is_api_up' => $healthInfo->isApiUp,
            'health_score' => $healthInfo->score,
            'latency_ms' => $healthInfo->latencyMs ?? $latencyMs,
            'response_code' => $healthInfo->responseCode ?? ($healthInfo->isStreamUp ? 200 : 503),
            'checked_at' => Carbon::now(),
        ]);

        // Dispatch health updated event
        event(new StationHealthUpdated($station, $log, $healthInfo->score));

        // Send alert notification if status transitioned to warning or offline
        if (config('radio.plugins.notifications', true) && $previousStatus !== $healthInfo->status && in_array($healthInfo->status, ['warning', 'offline'])) {
            $admins = User::whereIn('role', [UserRole::SuperAdmin, UserRole::Admin])->get();
            if ($admins->isNotEmpty()) {
                Notification::send($admins, new StationOfflineNotification(
                    $station,
                    $healthInfo->score,
                    $healthInfo->message ?? 'Station health warning detected.'
                ));
            }
        }

        return $log;
    }
}
