<?php

namespace Modules\Radio\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $station_id
 * @property string $status
 * @property string|null $message
 * @property string|null $title
 * @property string|null $artist
 * @property int $listeners
 * @property int|null $response_ms
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['station_id', 'status', 'message', 'title', 'artist', 'listeners', 'response_ms'])]
class RadioHarvesterLog extends Model
{
    use MassPrunable;

    /**
     * Number of days of probe log history to retain.
     */
    public const RETENTION_DAYS = 7;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'radio_harvester_logs';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'station_id' => 'integer',
            'listeners' => 'integer',
            'response_ms' => 'integer',
        ];
    }

    /**
     * Get the prunable model query (pruned daily by `model:prune`).
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subDays(self::RETENTION_DAYS));
    }

    /**
     * Get the station that this log entry belongs to.
     *
     * @return BelongsTo<RadioStation, $this>
     */
    public function station(): BelongsTo
    {
        return $this->belongsTo(RadioStation::class, 'station_id');
    }
}
