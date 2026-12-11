<?php

namespace Modules\News\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\News\Database\Factories\NewsCategoryFactory;
use Modules\News\Services\Public\NewsCacheVersion;
use Modules\Radio\Models\RadioStation;

/**
 * @property int $id
 * @property int $station_id
 * @property int|null $parent_id
 * @property string $name
 * @property string $slug
 * @property int $sort
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
#[Fillable(['station_id', 'parent_id', 'name', 'slug', 'sort'])]
class NewsCategory extends Model
{
    /** @use HasFactory<NewsCategoryFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort' => 'integer',
        ];
    }

    /**
     * Category and tag names appear in the public RSS feed, so changing
     * them invalidates the station's cached newsroom output.
     */
    protected static function booted(): void
    {
        static::saved(fn (NewsCategory $category) => NewsCacheVersion::bump($category->station_id));
        static::deleted(fn (NewsCategory $category) => NewsCacheVersion::bump($category->station_id));
    }

    protected static function newFactory(): NewsCategoryFactory
    {
        return NewsCategoryFactory::new();
    }

    /**
     * @return BelongsTo<RadioStation, $this>
     */
    public function station(): BelongsTo
    {
        return $this->belongsTo(RadioStation::class, 'station_id');
    }

    /**
     * @return BelongsTo<NewsCategory, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<NewsCategory, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * @return BelongsToMany<NewsPost, $this>
     */
    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(NewsPost::class, 'news_category_post', 'category_id', 'post_id');
    }
}
