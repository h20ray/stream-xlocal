<?php

namespace Modules\Radio\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $station_id
 * @property string $image_url
 * @property string|null $caption
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['station_id', 'image_url', 'caption', 'sort_order'])]
class RadioStationImage extends Model
{
    /**
     * Get the station that owns the image.
     */
    public function station(): BelongsTo
    {
        return $this->belongsTo(RadioStation::class, 'station_id');
    }
}
