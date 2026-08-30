<?php

/**
 * xLocal Pokémon TCG Engine - UserCard Model
 *
 * @author     Andoru Ray <https://xlocal.id>
 * @copyright  (c) xLocal. All rights reserved.
 */

namespace Modules\Ptcg\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string $card_id
 * @property int $quantity
 * @property Carbon $first_acquired_at
 */
class UserCard extends Model
{
    protected $fillable = [
        'user_id',
        'card_id',
        'quantity',
        'first_acquired_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'first_acquired_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<Card, $this>
     */
    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class, 'card_id');
    }
}
