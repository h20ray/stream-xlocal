<?php

/**
 * xLocal Pokémon TCG Engine - Expansion Model
 *
 * @author     Andoru Ray <https://xlocal.id>
 * @copyright  (c) xLocal. All rights reserved.
 */

namespace Modules\Ptcg\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $name
 * @property Carbon|null $release_date
 * @property int $total_cards
 * @property string|null $cards_url
 */
class Expansion extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'name',
        'release_date',
        'total_cards',
        'cards_url',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'release_date' => 'date',
            'total_cards' => 'integer',
        ];
    }

    /**
     * @return HasMany<Pack, $this>
     */
    public function packs(): HasMany
    {
        return $this->hasMany(Pack::class, 'expansion_id');
    }

    /**
     * @return HasMany<Card, $this>
     */
    public function cards(): HasMany
    {
        return $this->hasMany(Card::class, 'set_code');
    }
}
