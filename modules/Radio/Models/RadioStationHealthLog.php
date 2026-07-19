<?php

namespace Modules\Radio\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $station_id
 * @property string $status
 * @property bool $is_stream_up
 * @property bool $is_api_up
 * @property int $health_score
 * @property string|null $message
 * @property Carbon $checked_at
 */
#[Fillable(['station_id', 'status', 'is_stream_up', 'is_api_up', 'health_score', 'message', 'latency_ms', 'response_code', 'checked_at'])]
class RadioStationHealthLog extends Model
{
    /**
     * Indicates if the model should be stamp-dated.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_stream_up' => 'boolean',
            'is_api_up' => 'boolean',
            'health_score' => 'integer',
            'checked_at' => 'datetime',
        ];
    }

    /**
     * Get the station that owns the log.
     */
    public function station(): BelongsTo
    {
        return $this->belongsTo(RadioStation::class, 'station_id');
    }
}
