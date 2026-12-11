<?php

namespace Modules\News\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\News\Services\Public\NewsPostPresenter;
use Modules\News\Services\Public\NewsSeo;
use Modules\News\Services\Public\PublicNewsQuery;
use Modules\Radio\Models\RadioStation;

/**
 * Newsroom home: /{alias}/{newsPath}, paginated, with featured posts on top
 * of the first page and a ?q= search.
 */
class NewsIndexController extends Controller
{
    public const PER_PAGE = 15;

    public const FEATURED_LIMIT = 3;

    public function __construct(private readonly NewsPostPresenter $presenter) {}

    public function __invoke(Request $request, RadioStation $newsroomStation, string $newsPath): Response
    {
        $station = $newsroomStation;
        $search = $request->string('q')->squish()->limit(100, '')->toString();
        $query = PublicNewsQuery::for($station);
        $featured = [];

        if ($search === '') {
            $featuredPosts = PublicNewsQuery::for($station)
                ->where('is_featured', true)
                ->limit(self::FEATURED_LIMIT)
                ->get();

            // Featured posts are shown once, above the list on page 1.
            $query->whereKeyNot($featuredPosts->modelKeys());

            if ($request->integer('page', 1) <= 1) {
                $featured = $this->presenter->cards($featuredPosts, $station);
            }
        } else {
            PublicNewsQuery::search($query, $search);
        }

        $posts = $query->paginate(self::PER_PAGE)->withQueryString();
        $title = $this->title($station, $search, $posts->currentPage());
        $indexUrl = $this->presenter->urls->absolute('index', $station);
        $canonical = $search === '' && $posts->currentPage() > 1
            ? $this->presenter->urls->absolute('index', $station, ['page' => $posts->currentPage()])
            : $indexUrl;
        $locale = NewsSeo::locale();

        NewsSeo::forListing(
            station: $station,
            title: $title,
            description: $search === ''
                ? __('news_public.seo.index_description', ['station' => $station->name], $locale)
                : __('news_public.seo.search_description', ['station' => $station->name, 'query' => $search], $locale),
            canonicalUrl: $canonical,
            newsIndexUrl: $indexUrl,
            indexable: $search === '',
        );

        return Inertia::render('front/news/NewsIndex', [
            'station' => $this->presenter->station($station),
            'featured' => $featured,
            'posts' => $this->presenter->paginated($posts, $station),
            'search' => $search,
            'seo' => ['title' => $title],
        ]);
    }

    private function title(RadioStation $station, string $search, int $page): string
    {
        $locale = NewsSeo::locale();
        $title = $search === ''
            ? __('news_public.seo.index_title', ['station' => $station->name], $locale)
            : __('news_public.seo.search_title', ['station' => $station->name, 'query' => $search], $locale);

        return $page > 1 ? $title.' - '.__('news_public.page', ['page' => $page], $locale) : $title;
    }
}
