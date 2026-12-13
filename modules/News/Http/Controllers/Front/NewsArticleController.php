<?php

namespace Modules\News\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\News\Services\Public\NewsPostPresenter;
use Modules\News\Services\Public\NewsSeo;
use Modules\News\Services\Public\NewsViewCounter;
use Modules\News\Services\Public\PublicNewsQuery;
use Modules\Radio\Models\RadioStation;

/**
 * Article page: /{alias}/{newsPath}/{slug}. Only publicly visible posts.
 */
class NewsArticleController extends Controller
{
    public const RELATED_LIMIT = 4;

    public function __construct(private readonly NewsPostPresenter $presenter) {}

    public function __invoke(Request $request, NewsViewCounter $views, RadioStation $newsroomStation, string $newsPath, string $slug): Response
    {
        $station = $newsroomStation;
        $post = PublicNewsQuery::for($station)
            ->where('slug', $slug)
            ->with(['author', 'tags' => fn (Relation $query) => $query->orderBy('name')])
            ->firstOrFail();

        $views->record($request, $post);

        $categoryIds = $post->categories->modelKeys();
        $related = $categoryIds === []
            ? collect()
            : PublicNewsQuery::for($station)
                ->whereKeyNot($post->id)
                ->whereHas('categories', fn (Builder $query) => $query->whereIn('news_categories.id', $categoryIds))
                ->limit(self::RELATED_LIMIT)
                ->get();

        $article = $this->presenter->article($post, $station);

        NewsSeo::forArticle(
            post: $post,
            station: $station,
            canonicalUrl: $article['canonical_url'],
            newsIndexUrl: $this->presenter->urls->absolute('index', $station),
            description: $this->presenter->excerpt($post, 160),
            imageUrl: $article['image_url'],
        );

        return Inertia::render('front/news/NewsArticle', [
            'station' => $this->presenter->station($station),
            'post' => $article,
            'related' => $this->presenter->cards($related, $station),
            'seo' => ['title' => $post->title.' | '.$station->name],
        ]);
    }
}
