<?php

namespace Modules\Reward\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property int $user_id
 * @property string $type
 * @property int $amount
 * @property string $currency
 * @property string $source
 * @property string $reference_id
 * @property array<string, mixed>|null $metadata
 * @property Carbon $created_at
 * @property-read User|null $user
 */
class XLocalRewardEvent extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    public const TYPE_LISTENING_REWARD = 'listening_reward';

    public const TYPE_STREAK_BONUS = 'streak_bonus';

    public const TYPE_LEVEL_UP = 'level_up';

    public const TYPE_ADMIN_ADJUSTMENT = 'admin_adjustment';

    public const TYPE_PACK_PURCHASE = 'pack_purchase';

    public const TYPE_DAILY_CLAIM = 'daily_claim';

    public const CURRENCY_POINTS = 'points';

    public const CURRENCY_XP = 'xp';

    public const CURRENCY_COINS = 'coins';

    protected $table = 'xlocal_reward_events';

    protected $fillable = [
        'user_id',
        'type',
        'amount',
        'currency',
        'source',
        'reference_id',
        'metadata',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'metadata' => 'array',
            'created_at' => 'datetime',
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
