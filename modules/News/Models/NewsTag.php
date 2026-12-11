<?php

namespace Modules\News\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Modules\News\Database\Factories\NewsTagFactory;
use Modules\News\Services\Public\NewsCacheVersion;
use Modules\Radio\Models\RadioStation;

/**
 * @property int $id
 * @property int $station_id
 * @property string $name
 * @property string $slug
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
#[Fillable(['station_id', 'name', 'slug'])]
class NewsTag extends Model
{
    /** @use HasFactory<NewsTagFactory> */
    use HasFactory;

    /**
     * Category and tag names appear in the public RSS feed, so changing
     * them invalidates the station's cached newsroom output.
     */
    protected static function booted(): void
    {
        static::saved(fn (NewsTag $tag) => NewsCacheVersion::bump($tag->station_id));
        static::deleted(fn (NewsTag $tag) => NewsCacheVersion::bump($tag->station_id));
    }

    protected static function newFactory(): NewsTagFactory
    {
        return NewsTagFactory::new();
    }

    /**
     * @return BelongsTo<RadioStation, $this>
     */
    public function station(): BelongsTo
    {
        return $this->belongsTo(RadioStation::class, 'station_id');
    }

    /**
     * @return BelongsToMany<NewsPost, $this>
     */
    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(NewsPost::class, 'news_post_tag', 'tag_id', 'post_id');
    }
}
