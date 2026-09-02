<?php

namespace Modules\XPet\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property ?string $item_key
 * @property string $type
 * @property string $rarity
 * @property int $price_coins
 * @property int $min_streak_required
 * @property int $stock
 * @property bool $is_custom
 * @property bool $is_active
 * @property int $drop_weight
 * @property ?array<string, mixed> $metadata
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 */
class XPetItem extends Model
{
    protected $table = 'xpet_items';

    protected $fillable = [
        'name',
        'item_key',
        'type',
        'rarity',
        'price_coins',
        'min_streak_required',
        'stock',
        'is_custom',
        'is_active',
        'drop_weight',
        'metadata',
    ];

    protected $casts = [
        'id' => 'integer',
        'price_coins' => 'integer',
        'min_streak_required' => 'integer',
        'stock' => 'integer',
        'is_custom' => 'boolean',
        'is_active' => 'boolean',
        'drop_weight' => 'integer',
        'metadata' => 'array',
    ];

    /**
     * @param  Builder<XPetItem>  $query
     * @return Builder<XPetItem>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<XPetItem>  $query
     * @return Builder<XPetItem>
     */
    public function scopeType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    /**
     * @param  Builder<XPetItem>  $query
     * @return Builder<XPetItem>
     */
    public function scopeRarity(Builder $query, string $rarity): Builder
    {
        return $query->where('rarity', strtolower($rarity));
    }

    /**
     * @param  Builder<XPetItem>  $query
     * @return Builder<XPetItem>
     */
    public function scopeSkins(Builder $query): Builder
    {
        return $query->where('type', 'skin');
    }

    /**
     * @param  Builder<XPetItem>  $query
     * @return Builder<XPetItem>
     */
    public function scopeAccessories(Builder $query): Builder
    {
        return $query->where('type', 'accessory');
    }

    /**
     * @param  Builder<XPetItem>  $query
     * @return Builder<XPetItem>
     */
    public function scopeEmotes(Builder $query): Builder
    {
        return $query->where('type', 'emote');
    }
}
