<?php

namespace Modules\Radio\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property string|null $website
 * @property string|null $logo_url
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'slug', 'description', 'website', 'logo_url'])]
class RadioNetwork extends Model
{
    /**
     * Get the stations that belong to this network.
     *
     * @return HasMany<RadioStation, $this>
     */
    public function stations(): HasMany
    {
        return $this->hasMany(RadioStation::class, 'network_id');
    }
}
