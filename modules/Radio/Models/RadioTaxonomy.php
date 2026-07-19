<?php

namespace Modules\Radio\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $type
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['type', 'name', 'slug', 'description'])]
class RadioTaxonomy extends Model
{
    use HasFactory;

    /**
     * Get the stations associated with this taxonomy.
     */
    public function stations(): BelongsToMany
    {
        return $this->belongsToMany(RadioStation::class, 'radio_station_taxonomy', 'taxonomy_id', 'station_id');
    }
}
