<?php

namespace Modules\News\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Inertia;
use Inertia\Response;
use Modules\News\Models\NewsPost;
use Modules\News\Services\Public\NewsPostPresenter;
use Modules\News\Services\Public\NewsSeo;
use Modules\Radio\Models\RadioStation;

/**
 * Shared rendering for the category and tag listings.
 */
abstract class NewsTaxonomyController extends Controller
{
    public const PER_PAGE = 15;

    public function __construct(protected readonly NewsPostPresenter $presenter) {}

    /**
     * @param  'category'|'tag'  $type
     * @param  array{name: string, slug: string, url: string}  $taxonomy
     * @param  Builder<NewsPost>  $query
     */
    protected function renderListing(RadioStation $station, string $type, array $taxonomy, Builder $query): Response
    {
        $posts = $query->paginate(self::PER_PAGE)->withQueryString();
        $locale = NewsSeo::locale();
        $replace = ['name' => $taxonomy['name'], 'station' => $station->name];
        $title = __("news_public.seo.{$type}_title", $replace, $locale);

        if ($posts->currentPage() > 1) {
            $title .= ' - '.__('news_public.page', ['page' => $posts->currentPage()], $locale);
        }

        $extra = [$type => $taxonomy['slug']];
        if ($posts->currentPage() > 1) {
            $extra['page'] = $posts->currentPage();
        }

        NewsSeo::forListing(
            station: $station,
            title: $title,
            description: __("news_public.seo.{$type}_description", $replace, $locale),
            canonicalUrl: $this->presenter->urls->absolute($type, $station, $extra),
            newsIndexUrl: $this->presenter->urls->absolute('index', $station),
        );

        return Inertia::render('front/news/NewsTaxonomy', [
            'station' => $this->presenter->station($station),
            'taxonomy' => ['type' => $type, ...$taxonomy],
            'posts' => $this->presenter->paginated($posts, $station),
            'seo' => ['title' => $title],
        ]);
    }
}
