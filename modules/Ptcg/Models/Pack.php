<?php

/**
 * xLocal Pokémon TCG Engine - Pack Model
 *
 * @author     Andoru Ray <https://xlocal.id>
 * @copyright  (c) xLocal. All rights reserved.
 */

namespace Modules\Ptcg\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $expansion_id
 * @property string $name
 * @property string|null $image
 * @property string|null $image_png
 */
class Pack extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'expansion_id',
        'name',
        'image',
        'image_png',
    ];

    /**
     * @return BelongsTo<Expansion, $this>
     */
    public function expansion(): BelongsTo
    {
        return $this->belongsTo(Expansion::class, 'expansion_id');
    }
}
