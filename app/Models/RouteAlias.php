<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $alias
 * @property string $model_type
 * @property int $model_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['alias', 'model_type', 'model_id'])]
class RouteAlias extends Model
{
    /**
     * Get the parent aliasable model.
     *
     * @return MorphTo<Model, $this>
     */
    public function aliasable(): MorphTo
    {
        return $this->morphTo('aliasable', 'model_type', 'model_id');
    }
}
