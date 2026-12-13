<?php

namespace Modules\News\Services\Public;

use Modules\News\Models\NewsCategory;
use Modules\News\Models\NewsPost;
use Modules\Radio\Models\RadioStation;

/**
 * JSON shapes of the public News API (api/v1/stations/{slug}/news) for native
 * apps. Links are absolute, since an app has no site origin to resolve
 * relative paths against. Text helpers come from NewsPostPresenter so the API
 * and the web newsroom never disagree.
 */
class NewsApiPresenter
{
    /**
     * WordPress gives every import a default category; it says nothing to a reader.
     */
    public const HIDDEN_CATEGORY_SLUGS = ['uncategorized'];

    public function __construct(private readonly NewsPostPresenter $presenter) {}

    /**
     * @return array{id: int, slug: string, name: string, logo_url: string|null, accent_color: string|null, news_url: string}
     */
    public function station(RadioStation $station): array
    {
        $branding = $this->presenter->station($station);

        return [
            'id' => $station->id,
            'slug' => $station->slug,
            'name' => $station->name,
            'logo_url' => $branding['logo_url'],
            'accent_color' => $branding['accent_color'],
            'news_url' => $this->presenter->urls->absolute('index', $station),
        ];
    }

    /**
     * @return array{id: int, slug: string, title: string, excerpt: string, url: string, image_url: string|null, is_featured: bool, has_audio: bool, published_at: string|null, category: array{name: string, slug: string}|null}
     */
    public function card(NewsPost $post, RadioStation $station): array
    {
        $category = $post->relationLoaded('categories')
            ? $post->categories->first(fn (NewsCategory $category): bool => ! in_array($category->slug, self::HIDDEN_CATEGORY_SLUGS, true))
            : null;

        return [
            'id' => $post->id,
            'slug' => $post->slug,
            'title' => $post->title,
            'excerpt' => $this->presenter->excerpt($post, 180),
            'url' => $this->presenter->urls->absolute('show', $station, ['slug' => $post->slug]),
            'image_url' => $this->presenter->imageUrl($post),
            'is_featured' => $post->is_featured,
            'has_audio' => self::audioUrl($post->body) !== null,
            'published_at' => NewsPostPresenter::publishedAt($post)?->toAtomString(),
            'category' => $category ? ['name' => $category->name, 'slug' => $category->slug] : null,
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
     * Full article. Expects categories, tags and author loaded.
     *
     * @param  iterable<NewsPost>  $related
     * @return array<string, mixed>
     */
    public function article(NewsPost $post, RadioStation $station, iterable $related): array
    {
        $categories = [];
        foreach ($post->categories as $category) {
            if (! in_array($category->slug, self::HIDDEN_CATEGORY_SLUGS, true)) {
                $categories[] = ['name' => $category->name, 'slug' => $category->slug];
            }
        }

        $tags = [];
        foreach ($post->tags as $tag) {
            $tags[] = ['name' => $tag->name, 'slug' => $tag->slug];
        }

        return array_merge($this->card($post, $station), [
            'body' => $post->body,
            'audio_url' => self::audioUrl($post->body),
            'author' => $post->displayAuthor(),
            'categories' => $categories,
            'tags' => $tags,
            'related' => $this->cards($related, $station),
        ]);
    }

    /**
     * The station's categories that have public posts, biggest first.
     *
     * @return list<array{name: string, slug: string, count: int}>
     */
    public function categories(RadioStation $station): array
    {
        $counts = NewsPost::query()
            ->forStation($station)
            ->publiclyVisible()
            ->join('news_category_post', 'news_category_post.post_id', '=', 'news_posts.id')
            ->groupBy('news_category_post.category_id')
            ->selectRaw('news_category_post.category_id, count(*) as aggregate')
            ->pluck('aggregate', 'news_category_post.category_id')
            ->map(fn (mixed $count): int => (int) $count)
            ->all();

        $categories = NewsCategory::query()
            ->where('station_id', $station->id)
            ->whereIn('id', array_keys($counts))
            ->whereNotIn('slug', self::HIDDEN_CATEGORY_SLUGS)
            ->get()
            ->sortBy([
                fn (NewsCategory $a, NewsCategory $b): int => $counts[$b->id] <=> $counts[$a->id],
                ['sort', 'asc'],
                ['name', 'asc'],
            ]);

        $list = [];
        foreach ($categories as $category) {
            $list[] = ['name' => $category->name, 'slug' => $category->slug, 'count' => $counts[$category->id]];
        }

        return $list;
    }

    /**
     * First playable audio in the body (podcast posts embed an `<audio>`
     * player), so an app can hand it to its own player. Only http(s).
     */
    public static function audioUrl(?string $body): ?string
    {
        if ($body === null || stripos($body, '<audio') === false) {
            return null;
        }

        $patterns = [
            '/<audio\b[^>]*?\bsrc\s*=\s*(["\'])(.*?)\1/is',
            '/<audio\b.*?<source\b[^>]*?\bsrc\s*=\s*(["\'])(.*?)\1/is',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $body, $match) === 1) {
                $url = html_entity_decode($match[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');

                if (preg_match('#^https?://#i', $url) === 1) {
                    return $url;
                }
            }
        }

        return null;
    }
}
