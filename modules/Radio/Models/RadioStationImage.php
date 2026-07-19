<?php

namespace Modules\Radio\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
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

    /**
     * Get the image's URL.
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::make(
            get: function (?string $value) {
                if (empty($value)) {
                    return null;
                }

                // If the URL contains "storage/", let's resolve it dynamically.
                if (preg_match('#/?storage/(.+)$#', $value, $matches)) {
                    $path = $matches[1];

                    return asset('storage/'.$path);
                }

                return $value;
            }
        );
    }
}
