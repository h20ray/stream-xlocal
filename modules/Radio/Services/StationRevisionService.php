<?php

namespace Modules\Radio\Services;

use Modules\Radio\Models\RadioAuditLog;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Models\RadioStationRevision;

class StationRevisionService
{
    /**
     * Create a new revision version for a radio station.
     */
    public function saveRevision(RadioStation $station, ?int $userId = null): RadioStationRevision
    {
        $latestVersion = (int) $station->revisions()->max('version') ?: 0;

        return RadioStationRevision::create([
            'station_id' => $station->id,
            'user_id' => $userId ?? auth()->id(),
            'version' => $latestVersion + 1,
            'name' => $station->name,
            'settings_json' => $station->settings_json ?? [],
            'stream_url' => $station->stream_url,
            'api_base_url' => $station->api_base_url,
            'station_identifier' => $station->station_identifier,
            'created_at' => now(),
        ]);
    }

    /**
     * Log an administrative action to the audit logs.
     */
    public function logAction(
        string $action,
        ?RadioStation $station = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $userId = null
    ): RadioAuditLog {
        return RadioAuditLog::create([
            'user_id' => $userId ?? auth()->id(),
            'action' => $action,
            'auditable_type' => $station ? get_class($station) : null,
            'auditable_id' => $station ? $station->id : null,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }
}
