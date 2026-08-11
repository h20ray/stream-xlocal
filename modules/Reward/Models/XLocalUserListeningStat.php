<?php

namespace Modules\Reward\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $user_id
 * @property int $total_seconds
 * @property int $total_eligible_seconds
 * @property int $total_sessions
 * @property int $unique_stations_count
 * @property int $current_streak_days
 * @property Carbon|null $last_qualifying_date
 * @property Carbon|null $last_listened_at
 * @property-read User|null $user
 */
class XLocalUserListeningStat extends Model
{
    protected $table = 'xlocal_user_listening_stats';

    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $fillable = [
        'user_id',
        'total_seconds',
        'total_eligible_seconds',
        'total_sessions',
        'unique_stations_count',
        'current_streak_days',
        'last_qualifying_date',
        'last_listened_at',
    ];

    protected function casts(): array
    {
        return [
            'total_seconds' => 'integer',
            'total_eligible_seconds' => 'integer',
            'total_sessions' => 'integer',
            'unique_stations_count' => 'integer',
            'current_streak_days' => 'integer',
            'last_qualifying_date' => 'date',
            'last_listened_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
