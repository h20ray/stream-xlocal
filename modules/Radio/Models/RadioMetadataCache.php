<?php

namespace Modules\Radio\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $station_id
 * @property string|null $title
 * @property string|null $artist
 * @property int $listeners
 * @property string|null $artwork_url
 * @property array|null $history_json
 * @property int|null $played_at
 * @property int|null $duration
 * @property Carbon|null $updated_at
 */
#[Fillable(['station_id', 'title', 'artist', 'listeners', 'artwork_url', 'history_json', 'played_at', 'duration'])]
class RadioMetadataCache extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'radio_metadata_cache';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'station_id';

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = false;

    /**
     * Indicates if the model should be stamp-dated.
     *
     * @var bool
     */
    public $timestamps = true;

    /**
     * No created_at column on this table.
     *
     * @var string|null
     */
    public const CREATED_AT = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'history_json' => 'array',
            'listeners' => 'integer',
            'played_at' => 'integer',
            'duration' => 'integer',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Get the station that owns the metadata.
     */
    public function station(): BelongsTo
    {
        return $this->belongsTo(RadioStation::class, 'station_id');
    }
}
