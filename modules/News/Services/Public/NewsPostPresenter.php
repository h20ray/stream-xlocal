<?php

namespace Modules\News\Services\Public;

use App\Services\SeoService;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Modules\News\Models\NewsCategory;
use Modules\News\Models\NewsPost;
use Modules\News\Models\NewsTag;
use Modules\Radio\Models\RadioStation;

/**
 * Turns stations and posts into the props of the public newsroom pages.
 */
class NewsPostPresenter
{
    public function __construct(public readonly NewsroomUrls $urls) {}

    /**
     * Station branding for the newsroom header.
     *
     * @return array{id: int, name: string, logo_url: string|null, banner_url: string|null, frequency: string|null, city: string|null, accent_color: string|null, public_url: string, news_url: string, rss_url: string}
     */
    public function station(RadioStation $station): array
    {
        $settings = $station->settings_json ?? [];
        $themeColor = is_string($settings['pwa_theme_color'] ?? null) ? $settings['pwa_theme_color'] : null;

        return [
            'id' => $station->id,
            'name' => $station->name,
            'logo_url' => $station->logo_url,
            'banner_url' => $station->banner_url ?: $station->cover_url,
            'frequency' => $station->frequency,
            'city' => $station->city,
            'accent_color' => $station->primary_color ?: $themeColor,
            'public_url' => $station->publicPath(),
            'news_url' => $this->urls->path('index', $station),
            'rss_url' => $this->urls->path('rss', $station),
        ];
    }

    /**
     * Compact post data for lists and cards.
     *
     * @return array{id: int, title: string, excerpt: string, url: string, image_url: string|null, is_featured: bool, published_at: string|null, published_at_label: string|null, category: array{name: string, url: string}|null}
     */
    public function card(NewsPost $post, RadioStation $station): array
    {
        $category = $post->relationLoaded('categories') ? $post->categories->first() : null;

        return [
            'id' => $post->id,
            'title' => $post->title,
            'excerpt' => $this->excerpt($post, 180),
            'url' => $this->urls->path('show', $station, ['slug' => $post->slug]),
            'image_url' => $this->imageUrl($post),
            'is_featured' => $post->is_featured,
            'published_at' => self::publishedAt($post)?->toAtomString(),
            'published_at_label' => $this->dateLabel(self::publishedAt($post)),
            'category' => $category ? $this->category($category, $station) : null,
        ];
    }

    /**
     * @param  iterable<NewsPost>  $posts
     * @return list<array<string, mixed>>
     */
    public function cards(iterable $posts, RadioStation $station): array
    {
        $cards = [];

        foreach ($posts as $post) {
            $cards[] = $this->card($post, $station);
        }

        return $cards;
    }

    /**
     * Full article data. Expects categories, tags and author loaded.
     *
     * @return array<string, mixed>
     */
    public function article(NewsPost $post, RadioStation $station): array
    {
        $categories = [];
        foreach ($post->categories as $category) {
            $categories[] = $this->category($category, $station);
        }

        $tags = [];
        foreach ($post->tags as $tag) {
            $tags[] = $this->tag($tag, $station);
        }

        return [
            'id' => $post->id,
            'title' => $post->title,
            'excerpt' => $post->excerpt,
            'body' => $post->body,
            'url' => $this->urls->path('show', $station, ['slug' => $post->slug]),
            'canonical_url' => $this->urls->absolute('show', $station, ['slug' => $post->slug]),
            'image_url' => $this->imageUrl($post),
            'published_at' => self::publishedAt($post)?->toAtomString(),
            'published_at_label' => $this->dateLabel(self::publishedAt($post)),
            'author' => $post->displayAuthor(),
            'categories' => $categories,
            'tags' => $tags,
        ];
    }

    /**
     * @param  LengthAwarePaginator<int, NewsPost>  $paginator
     * @return array{data: list<array<string, mixed>>, current_page: int, last_page: int, total: int, prev_page_url: string|null, next_page_url: string|null}
     */
    public function paginated(LengthAwarePaginator $paginator, RadioStation $station): array
    {
        /** @var iterable<NewsPost> $items */
        $items = $paginator->items();

        return [
            'data' => $this->cards($items, $station),
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'total' => $paginator->total(),
            'prev_page_url' => $paginator->previousPageUrl(),
            'next_page_url' => $paginator->hasMorePages() ? $paginator->nextPageUrl() : null,
        ];
    }

    /**
     * @return array{name: string, slug: string, url: string}
     */
    public function category(NewsCategory $category, RadioStation $station): array
    {
        return [
            'name' => $category->name,
            'slug' => $category->slug,
            'url' => $this->urls->path('category', $station, ['category' => $category->slug]),
        ];
    }

    /**
     * @return array{name: string, slug: string, url: string}
     */
    public function tag(NewsTag $tag, RadioStation $station): array
    {
        return [
            'name' => $tag->name,
            'slug' => $tag->slug,
            'url' => $this->urls->path('tag', $station, ['tag' => $tag->slug]),
        ];
    }

    /**
     * The stored excerpt, else the start of the body as plain text.
     */
    public function excerpt(NewsPost $post, int $limit = 160): string
    {
        $text = $post->excerpt ?: $post->body;
        $text = html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));

        return Str::limit($text, $limit);
    }

    /**
     * Absolute featured image URL, or null.
     */
    public function imageUrl(NewsPost $post): ?string
    {
        return SeoService::resolveOgImage($post->featured_image_url) ?: null;
    }

    /**
     * The post's publish instant. Read through getAttribute() because the
     * app's date factory returns CarbonImmutable while the model's PHPDoc
     * declares Illuminate\Support\Carbon.
     */
    public static function publishedAt(NewsPost $post): ?CarbonInterface
    {
        $value = $post->getAttribute('published_at');

        return $value instanceof CarbonInterface ? $value : null;
    }

    /**
     * Last meaningful change: updated_at, but never before the publish time
     * (scheduled posts are often saved long before they go live).
     */
    public static function modifiedAt(NewsPost $post): ?CarbonInterface
    {
        $published = self::publishedAt($post);
        $updated = $post->getAttribute('updated_at');

        if ($updated instanceof CarbonInterface && ($published === null || $updated->greaterThan($published))) {
            return $updated;
        }

        return $published;
    }

    /**
     * Indonesian date label in the app timezone, e.g. "11 Desember 2026, 14.05 WIB".
     */
    public function dateLabel(?CarbonInterface $date): ?string
    {
        if ($date === null) {
            return null;
        }

        return $date->copy()
            ->setTimezone((string) config('app.timezone'))
            ->locale('id')
            ->translatedFormat('j F Y, H.i T');
    }
}
