<?php

namespace Modules\Radio\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $station_id
 * @property string $title
 * @property string $artist
 * @property string|null $album
 * @property int $listeners_count
 * @property string|null $artwork_url
 * @property Carbon $played_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['station_id', 'title', 'artist', 'album', 'listeners_count', 'artwork_url', 'played_at'])]
class RadioSongHistory extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'radio_song_history';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'played_at' => 'datetime',
            'listeners_count' => 'integer',
        ];
    }

    /**
     * Get the station that this history entry belongs to.
     */
    public function station(): BelongsTo
    {
        return $this->belongsTo(RadioStation::class, 'station_id');
    }
}
