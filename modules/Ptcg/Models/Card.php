<?php

/**
 * xLocal Pokémon TCG Engine - Card Model
 *
 * @author     Andoru Ray <https://xlocal.id>
 * @copyright  (c) xLocal. All rights reserved.
 */

namespace Modules\Ptcg\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $name
 * @property string $set_code
 * @property string $set_name
 * @property string|null $pack
 * @property Carbon|null $release_date
 * @property string $type
 * @property string|null $subtype
 * @property string|null $stage
 * @property string|null $evolves_from
 * @property string|null $rarity
 * @property int|null $pack_points
 * @property bool $ex
 * @property bool $mega
 * @property bool $shiny
 * @property array<int, string>|null $special_tags
 * @property string|null $art_style
 * @property int|null $health
 * @property int|null $retreat
 * @property string|null $weakness
 * @property array<int, array<string, mixed>>|null $ability
 * @property array<int, array<string, mixed>>|null $attacks
 * @property string|null $card_text
 * @property string|null $flavour_text
 * @property string|null $artist
 * @property int|null $deck_builder_nr
 * @property string|null $image
 * @property string|null $image_png
 * @property array<int, array<string, mixed>>|null $alternate_versions
 */
class Card extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'name',
        'set_code',
        'set_name',
        'pack',
        'release_date',
        'type',
        'subtype',
        'stage',
        'evolves_from',
        'rarity',
        'pack_points',
        'ex',
        'mega',
        'shiny',
        'special_tags',
        'art_style',
        'health',
        'retreat',
        'weakness',
        'ability',
        'attacks',
        'card_text',
        'flavour_text',
        'artist',
        'deck_builder_nr',
        'image',
        'image_png',
        'alternate_versions',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'release_date' => 'date',
            'pack_points' => 'integer',
            'ex' => 'boolean',
            'mega' => 'boolean',
            'shiny' => 'boolean',
            'special_tags' => 'array',
            'health' => 'integer',
            'retreat' => 'integer',
            'ability' => 'array',
            'attacks' => 'array',
            'deck_builder_nr' => 'integer',
            'alternate_versions' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Expansion, $this>
     */
    public function expansion(): BelongsTo
    {
        return $this->belongsTo(Expansion::class, 'set_code');
    }

    /**
     * @return HasMany<UserCard, $this>
     */
    public function userCards(): HasMany
    {
        return $this->hasMany(UserCard::class, 'card_id');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_cards', 'card_id', 'user_id')
            ->withPivot('quantity', 'first_acquired_at')
            ->withTimestamps();
    }
}
