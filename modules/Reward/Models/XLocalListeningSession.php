<?php

namespace Modules\Reward\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Modules\Radio\Models\RadioStation;

/**
 * @property string $id
 * @property int $user_id
 * @property int $station_id
 * @property string $status
 * @property Carbon $started_at
 * @property Carbon $last_heartbeat_at
 * @property Carbon|null $ended_at
 * @property int $sequence_number
 * @property int $eligible_seconds
 * @property int $rewarded_seconds
 * @property-read User|null $user
 * @property-read RadioStation|null $station
 */
class XLocalListeningSession extends Model
{
    use HasUuids;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_PAUSED = 'paused';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_INVALID = 'invalid';

    protected $table = 'xlocal_listening_sessions';

    protected $fillable = [
        'user_id',
        'station_id',
        'status',
        'started_at',
        'last_heartbeat_at',
        'ended_at',
        'sequence_number',
        'eligible_seconds',
        'rewarded_seconds',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'last_heartbeat_at' => 'datetime',
            'ended_at' => 'datetime',
            'sequence_number' => 'integer',
            'eligible_seconds' => 'integer',
            'rewarded_seconds' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<RadioStation, $this>
     */
    public function station(): BelongsTo
    {
        return $this->belongsTo(RadioStation::class, 'station_id');
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }
}
