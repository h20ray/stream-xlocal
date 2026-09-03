<?php

namespace Modules\Radio\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $canonical_title
 * @property string $canonical_artist
 * @property string $slug
 * @property string|null $genre
 * @property int $play_count
 * @property bool $is_chart_excluded
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['canonical_title', 'canonical_artist', 'slug', 'genre', 'play_count', 'is_chart_excluded'])]
class RadioTrack extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'radio_tracks';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'play_count' => 'integer',
            'is_chart_excluded' => 'boolean',
        ];
    }

    /**
     * Scope a query to only include tracks not excluded from top chart.
     *
     * @param  Builder<RadioTrack>  $query
     * @return Builder<RadioTrack>
     */
    public function scopeNotExcludedFromChart(Builder $query): Builder
    {
        return $query->where('is_chart_excluded', false);
    }

    /**
     * Get all variants for this track.
     *
     * @return HasMany<RadioTrackVariant, $this>
     */
    public function variants(): HasMany
    {
        return $this->hasMany(RadioTrackVariant::class, 'track_id');
    }

    /**
     * Get all song history entries associated with this canonical track.
     *
     * @return HasMany<RadioSongHistory, $this>
     */
    public function histories(): HasMany
    {
        return $this->hasMany(RadioSongHistory::class, 'track_id');
    }
}
