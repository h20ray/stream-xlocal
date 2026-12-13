<?php

namespace Modules\News\Models;

use App\Models\User;
use Carbon\CarbonInterface;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Modules\News\Database\Factories\NewsPostFactory;
use Modules\News\Enums\NewsPostStatus;
use Modules\News\Services\NewsHtmlSanitizer;
use Modules\News\Services\Public\NewsCacheVersion;
use Modules\Radio\Models\RadioStation;

/**
 * @property int $id
 * @property int $station_id
 * @property int|null $author_id
 * @property string|null $byline
 * @property string $title
 * @property string $slug
 * @property string|null $excerpt
 * @property string $body
 * @property NewsPostStatus $status
 * @property bool $is_featured
 * @property string|null $featured_image_url
 * @property int $view_count
 * @property CarbonInterface|null $published_at
 * @property int|null $legacy_wp_id
 * @property string|null $legacy_url
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read RadioStation $station
 * @property-read User|null $author
 */
#[Fillable([
    'station_id', 'author_id', 'byline', 'title', 'slug', 'excerpt', 'body', 'status',
    'is_featured', 'featured_image_url', 'published_at', 'legacy_wp_id', 'legacy_url',
])]
class NewsPost extends Model
{
    /** @use HasFactory<NewsPostFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'draft',
        'is_featured' => false,
        'body' => '',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => NewsPostStatus::class,
            'is_featured' => 'boolean',
            'view_count' => 'integer',
            'published_at' => 'datetime',
            'legacy_wp_id' => 'integer',
        ];
    }

    /**
     * published_at is an instant. Like every datetime column in this app it
     * is stored as naive wall-clock time in config('app.timezone')
     * (Asia/Jakarta); a DateTimeInterface in any other zone (e.g. UTC from the
     * importer or a browser) is converted first so the instant is preserved.
     *
     * @return Attribute<CarbonInterface|null, mixed>
     */
    protected function publishedAt(): Attribute
    {
        return Attribute::make(
            set: fn (mixed $value): mixed => $value instanceof DateTimeInterface
                ? Carbon::instance($value)->setTimezone((string) config('app.timezone'))->format($this->getDateFormat())
                : $value,
        );
    }

    /**
     * Sanitize the body on every save so no unsafe HTML reaches the table,
     * whichever path (editor, importer, tinker) wrote it.
     */
    protected static function booted(): void
    {
        static::saving(function (NewsPost $post): void {
            if ($post->isDirty('body')) {
                $post->body = app(NewsHtmlSanitizer::class)->sanitize((string) $post->body);
            }
        });

        static::saved(fn (NewsPost $post) => NewsCacheVersion::bump($post->station_id));
        static::deleted(fn (NewsPost $post) => NewsCacheVersion::bump($post->station_id));
    }

    protected static function newFactory(): NewsPostFactory
    {
        return NewsPostFactory::new();
    }

    /**
     * @return BelongsTo<RadioStation, $this>
     */
    public function station(): BelongsTo
    {
        return $this->belongsTo(RadioStation::class, 'station_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * @return BelongsToMany<NewsCategory, $this>
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(NewsCategory::class, 'news_category_post', 'post_id', 'category_id');
    }

    /**
     * @return BelongsToMany<NewsTag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(NewsTag::class, 'news_post_tag', 'post_id', 'tag_id');
    }

    /**
     * Posts of one station.
     *
     * @param  Builder<NewsPost>  $query
     * @return Builder<NewsPost>
     */
    public function scopeForStation(Builder $query, RadioStation|int $station): Builder
    {
        return $query->where('station_id', $station instanceof RadioStation ? $station->id : $station);
    }

    /**
     * Posts readers may see: published with a publish time in the past.
     *
     * @param  Builder<NewsPost>  $query
     * @return Builder<NewsPost>
     */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->where('status', NewsPostStatus::Published->value)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /**
     * Name shown as the writer: the author's name, else the stored byline.
     */
    public function displayAuthor(): ?string
    {
        return $this->author->name ?? $this->byline;
    }

    /**
     * Build a slug from $source that is unique within the station.
     */
    public static function uniqueSlugFor(int $stationId, string $source, ?int $ignorePostId = null): string
    {
        $base = Str::slug($source) ?: 'post';
        $base = Str::limit($base, 200, '');
        $slug = $base;
        $suffix = 2;

        while (static::query()
            ->where('station_id', $stationId)
            ->where('slug', $slug)
            ->when($ignorePostId, fn (Builder $query) => $query->whereKeyNot($ignorePostId))
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
