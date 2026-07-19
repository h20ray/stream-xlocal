<?php

namespace Modules\Radio\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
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
class RadioGenre extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'radio_taxonomies';

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'type' => 'genre',
    ];

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        static::addGlobalScope('genre', function (Builder $builder) {
            $builder->where('type', 'genre');
        });

        static::creating(function ($model) {
            $model->type = 'genre';
        });
    }

    /**
     * Get the stations for this genre.
     */
    public function stations(): BelongsToMany
    {
        return $this->belongsToMany(RadioStation::class, 'radio_station_taxonomy', 'taxonomy_id', 'station_id');
    }
}
