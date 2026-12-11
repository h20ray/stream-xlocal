<?php

namespace Modules\News\Services\Public;

use App\Services\SeoService;
use Modules\News\Models\NewsPost;
use Modules\Radio\Models\RadioStation;

/**
 * SEO view variables (title, description, canonical, OG/Twitter, JSON-LD)
 * for the public newsroom, shared the same way SeoService does for the rest
 * of the site so resources/views/app.blade.php renders them.
 */
class NewsSeo extends SeoService
{
    /**
     * Locale for server-rendered newsroom text (SEO, RSS): the site language
     * setting, as the frontend uses, with Indonesian as the fallback.
     */
    public static function locale(): string
    {
        $locale = self::setting('site_language', 'id');

        return in_array($locale, ['en', 'id'], true) ? $locale : 'id';
    }

    /**
     * Newsroom listing pages: index, search, category and tag.
     */
    public static function forListing(
        RadioStation $station,
        string $title,
        string $description,
        string $canonicalUrl,
        string $newsIndexUrl,
        bool $indexable = true,
    ): void {
        $siteTitle = self::setting('site_title', config('app.name', 'xLocal'));

        self::share([
            'seoTitle' => "{$title} - {$siteTitle}",
            'seoDescription' => $description,
            'seoKeywords' => implode(', ', array_filter([$station->name, __('news_public.news', [], self::locale()), $station->city])),
            'seoOgImage' => self::stationImage($station),
            'seoOgType' => 'website',
            'seoCanonical' => $canonicalUrl,
            'seoUrl' => $canonicalUrl,
            'seoRobots' => $indexable ? 'index, follow' : 'noindex, follow',
            'seoJsonLd' => [
                '@context' => 'https://schema.org',
                '@graph' => [
                    [
                        '@type' => 'CollectionPage',
                        '@id' => $canonicalUrl.'#webpage',
                        'url' => $canonicalUrl,
                        'name' => $title,
                        'description' => $description,
                        'isPartOf' => ['@id' => self::getAuthoritativeAppUrl().'/#website'],
                    ],
                    self::breadcrumbs($station, $newsIndexUrl, $canonicalUrl === $newsIndexUrl ? null : [$title, $canonicalUrl]),
                ],
            ],
        ]);
    }

    /**
     * Article page, with NewsArticle JSON-LD.
     */
    public static function forArticle(
        NewsPost $post,
        RadioStation $station,
        string $canonicalUrl,
        string $newsIndexUrl,
        string $description,
        ?string $imageUrl,
    ): void {
        $siteTitle = self::setting('site_title', config('app.name', 'xLocal'));
        $image = $imageUrl ?: self::stationImage($station);
        $author = $post->displayAuthor();
        $published = NewsPostPresenter::publishedAt($post);
        $modified = NewsPostPresenter::modifiedAt($post);
        $tagNames = $post->tags->pluck('name')->all();
        $logo = self::resolveOgImage($station->logo_url);

        $article = array_filter([
            '@type' => 'NewsArticle',
            '@id' => $canonicalUrl.'#article',
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $canonicalUrl],
            'url' => $canonicalUrl,
            'headline' => mb_substr($post->title, 0, 110),
            'description' => $description,
            'image' => $image ? [$image] : null,
            'datePublished' => $published?->toAtomString(),
            'dateModified' => $modified?->toAtomString(),
            'author' => $author
                ? ['@type' => 'Person', 'name' => $author]
                : ['@type' => 'Organization', 'name' => $station->name, 'url' => $station->publicUrl()],
            'publisher' => array_filter([
                '@type' => 'Organization',
                'name' => $station->name,
                'url' => $station->publicUrl(),
                'logo' => $logo ? ['@type' => 'ImageObject', 'url' => $logo] : null,
            ]),
            'articleSection' => $post->categories->first()?->name,
            'keywords' => $tagNames ? implode(', ', $tagNames) : null,
            'inLanguage' => 'id-ID',
        ], fn (mixed $value): bool => $value !== null);

        self::share([
            'seoTitle' => "{$post->title} | {$station->name} - {$siteTitle}",
            'seoDescription' => $description,
            'seoKeywords' => implode(', ', array_unique(array_filter([...$tagNames, $station->name, __('news_public.news', [], self::locale())]))),
            'seoOgImage' => $image,
            'seoOgType' => 'article',
            'seoCanonical' => $canonicalUrl,
            'seoUrl' => $canonicalUrl,
            'seoRobots' => 'index, follow, max-image-preview:large',
            'seoJsonLd' => [
                '@context' => 'https://schema.org',
                '@graph' => [
                    $article,
                    self::breadcrumbs($station, $newsIndexUrl, [$post->title, $canonicalUrl]),
                ],
            ],
        ]);
    }

    /**
     * Home > Station > News (> current page).
     *
     * @param  array{0: string, 1: string}|null  $current  [name, url]
     * @return array<string, mixed>
     */
    private static function breadcrumbs(RadioStation $station, string $newsIndexUrl, ?array $current): array
    {
        $items = [
            ['name' => __('news_public.home', [], self::locale()), 'item' => self::getAuthoritativeAppUrl()],
            ['name' => $station->name, 'item' => $station->publicUrl()],
            ['name' => __('news_public.news', [], self::locale()), 'item' => $newsIndexUrl],
        ];

        if ($current !== null) {
            $items[] = ['name' => $current[0], 'item' => $current[1]];
        }

        $list = [];
        foreach ($items as $index => $item) {
            $list[] = ['@type' => 'ListItem', 'position' => $index + 1, 'name' => $item['name'], 'item' => $item['item']];
        }

        return ['@type' => 'BreadcrumbList', 'itemListElement' => $list];
    }

    private static function stationImage(RadioStation $station): string
    {
        return self::resolveOgImage(
            $station->banner_url ?: ($station->cover_url ?: ($station->logo_url ?: self::setting('radio_seo_default_og_image', ''))),
        );
    }
}
