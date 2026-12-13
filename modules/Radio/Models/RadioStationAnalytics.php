<?php

namespace Modules\Radio\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $station_id
 * @property int $listeners_count
 * @property Carbon $recorded_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['station_id', 'listeners_count', 'recorded_at'])]
class RadioStationAnalytics extends Model
{
    use HasFactory, MassPrunable;

    /**
     * Number of days of raw listener count snapshots to retain.
     */
    public const RETENTION_DAYS = 90;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'radio_station_analytics';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'recorded_at' => 'datetime',
            'listeners_count' => 'integer',
        ];
    }

    /**
     * Get the prunable model query (pruned daily by `model:prune`).
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return static::where('recorded_at', '<', now()->subDays(self::RETENTION_DAYS));
    }

    /**
     * Get the station that this analytics record belongs to.
     */
    public function station(): BelongsTo
    {
        return $this->belongsTo(RadioStation::class, 'station_id');
    }
}
