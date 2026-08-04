<?php

namespace Modules\Radio\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $track_id
 * @property string $variant_title
 * @property string $variant_artist
 * @property string $version_type
 * @property string|null $genre
 * @property string|null $itunes_track_id
 * @property string|null $artwork_url
 * @property int $play_count
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['track_id', 'variant_title', 'variant_artist', 'version_type', 'genre', 'itunes_track_id', 'artwork_url', 'play_count'])]
class RadioTrackVariant extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'radio_track_variants';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'play_count' => 'integer',
        ];
    }

    /**
     * Get the parent canonical track.
     *
     * @return BelongsTo<RadioTrack, $this>
     */
    public function parentTrack(): BelongsTo
    {
        return $this->belongsTo(RadioTrack::class, 'track_id');
    }

    /**
     * Get all song history entries associated with this variant.
     *
     * @return HasMany<RadioSongHistory, $this>
     */
    public function histories(): HasMany
    {
        return $this->hasMany(RadioSongHistory::class, 'track_variant_id');
    }
}
