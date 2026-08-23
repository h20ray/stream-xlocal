<?php

namespace Modules\Reward\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $user_id
 * @property int $points
 * @property int $xp
 * @property int $level
 * @property int $coins
 * @property Carbon|null $last_daily_claim_at
 * @property-read User|null $user
 */
class XLocalUserRewardBalance extends Model
{
    protected $table = 'xlocal_user_reward_balances';

    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $fillable = [
        'user_id',
        'points',
        'xp',
        'level',
        'coins',
        'last_daily_claim_at',
    ];

    protected function casts(): array
    {
        return [
            'points' => 'integer',
            'xp' => 'integer',
            'level' => 'integer',
            'coins' => 'integer',
            'last_daily_claim_at' => 'datetime',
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
