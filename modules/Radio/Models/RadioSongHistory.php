<?php

namespace Modules\Radio\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $station_id
 * @property string $content_type
 * @property int|null $track_id
 * @property int|null $track_variant_id
 * @property string $title
 * @property string $artist
 * @property string|null $album
 * @property string|null $genre
 * @property int $listeners_count
 * @property string|null $artwork_url
 * @property Carbon $played_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int $play_count Populated only on aggregate queries (count(*) as play_count)
 */
#[Fillable(['station_id', 'content_type', 'track_id', 'track_variant_id', 'title', 'artist', 'album', 'genre', 'listeners_count', 'artwork_url', 'played_at'])]
class RadioSongHistory extends Model
{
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
     *
     * @return BelongsTo<RadioStation, $this>
     */
    public function station(): BelongsTo
    {
        return $this->belongsTo(RadioStation::class, 'station_id');
    }

    /**
     * Get the parent canonical track.
     *
     * @return BelongsTo<RadioTrack, $this>
     */
    public function track(): BelongsTo
    {
        return $this->belongsTo(RadioTrack::class, 'track_id');
    }

    /**
     * Get the track variant.
     *
     * @return BelongsTo<RadioTrackVariant, $this>
     */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(RadioTrackVariant::class, 'track_variant_id');
    }
}
