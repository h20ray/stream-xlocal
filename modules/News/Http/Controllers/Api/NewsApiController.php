<?php

namespace Modules\News\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Modules\News\Http\Controllers\Front\NewsArticleController;
use Modules\News\Http\Controllers\Front\NewsIndexController;
use Modules\News\Models\NewsPost;
use Modules\News\Services\NewsroomStationResolver;
use Modules\News\Services\Public\NewsApiPresenter;
use Modules\News\Services\Public\NewsCacheVersion;
use Modules\News\Services\Public\NewsViewCounter;
use Modules\News\Services\Public\PublicNewsQuery;
use Modules\Radio\Models\RadioStation;

/**
 * Public News API for native apps:
 * - GET api/v1/stations/{slug}/news?page=&category=&q= : cards, featured, categories
 * - GET api/v1/stations/{slug}/news/{postSlug}          : full article (counts a view)
 *
 * Same visibility, featured and related rules as the web newsroom. A station
 * whose newsroom is off or whose Pro plan lapsed is a 404, which apps read as
 * "no news section".
 */
class NewsApiController extends Controller
{
    public const CACHE_SECONDS = 600;

    public function __construct(
        private readonly NewsroomStationResolver $resolver,
        private readonly NewsApiPresenter $presenter,
    ) {}

    public function index(Request $request, string $slug): JsonResponse
    {
        $station = $this->station($slug);
        $page = max(1, $request->integer('page', 1));
        $category = $request->string('category')->trim()->limit(100, '')->toString();
        $search = $request->string('q')->squish()->limit(100, '')->toString();

        // Search terms are unbounded, so only browsing is cached.
        if ($search !== '') {
            return $this->respond($request, $this->listing($station, $page, $category, $search));
        }

        $cacheKey = 'news:api:index:'.$station->id.':'.NewsCacheVersion::for($station->id).':'.$page.':'.md5($category);
        $payload = Cache::get($cacheKey);

        if (! is_array($payload)) {
            $payload = $this->listing($station, $page, $category, $search);

            if ($this->isCacheable($payload, $page, $category)) {
                Cache::put($cacheKey, $payload, self::CACHE_SECONDS);
            }
        }

        return $this->respond($request, $payload);
    }

    public function show(Request $request, NewsViewCounter $views, string $slug, string $postSlug): JsonResponse
    {
        $station = $this->station($slug);
        $post = PublicNewsQuery::for($station)
            ->where('slug', $postSlug)
            ->with(['author', 'tags' => fn (Relation $query) => $query->orderBy('name')])
            ->first();

        if (! $post) {
            abort(404);
        }

        $views->record($request, $post);

        $categoryIds = $post->categories->modelKeys();
        $related = $categoryIds === []
            ? collect()
            : PublicNewsQuery::for($station)
                ->whereKeyNot($post->id)
                ->whereHas('categories', fn (Builder $query) => $query->whereIn('news_categories.id', $categoryIds))
                ->limit(NewsArticleController::RELATED_LIMIT)
                ->get();

        // Private: a shared cache answering repeat reads would skip the view counter.
        return $this->respond($request, [
            'station' => $this->presenter->station($station),
            'data' => $this->presenter->article($post, $station, $related),
        ], shared: false);
    }

    private function station(string $slug): RadioStation
    {
        $station = $this->resolver->findForApi($slug);

        if (! $station) {
            abort(404);
        }

        return $station;
    }

    /**
     * @return array<string, mixed>
     */
    private function listing(RadioStation $station, int $page, string $category, string $search): array
    {
        $query = PublicNewsQuery::for($station);
        $featured = [];

        // Like the web index: featured posts sit above an unfiltered list, once.
        if ($category === '' && $search === '') {
            $featuredPosts = PublicNewsQuery::for($station)
                ->where('is_featured', true)
                ->limit(NewsIndexController::FEATURED_LIMIT)
                ->get();

            $query->whereKeyNot($featuredPosts->modelKeys());

            if ($page === 1) {
                $featured = $this->presenter->cards($featuredPosts, $station);
            }
        }

        if ($category !== '') {
            $query->whereHas('categories', fn (Builder $inner) => $inner->where('news_categories.slug', $category));
        }

        if ($search !== '') {
            PublicNewsQuery::search($query, $search);
        }

        $posts = $query->paginate(NewsIndexController::PER_PAGE, ['*'], 'page', $page);

        /** @var iterable<NewsPost> $items */
        $items = $posts->items();

        return [
            'station' => $this->presenter->station($station),
            'featured' => $featured,
            'categories' => $this->presenter->categories($station),
            'data' => $this->presenter->cards($items, $station),
            'meta' => [
                'current_page' => $posts->currentPage(),
                'last_page' => $posts->lastPage(),
                'per_page' => $posts->perPage(),
                'total' => $posts->total(),
            ],
        ];
    }

    /**
     * Only real pages are cached: a page past the end or an unknown category
     * slug would let any client fill the cache with empty listings.
     *
     * @param  array<string, mixed>  $payload
     */
    private function isCacheable(array $payload, int $page, string $category): bool
    {
        if ($page > 1 && $page > $payload['meta']['last_page']) {
            return false;
        }

        return $category === '' || in_array($category, array_column($payload['categories'], 'slug'), true);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function respond(Request $request, array $payload, bool $shared = true): JsonResponse
    {
        $response = response()->json($payload);
        $response->setEtag(md5((string) $response->getContent()));
        $shared ? $response->setPublic() : $response->setPrivate();
        $response->setMaxAge(60);
        $response->isNotModified($request);

        return $response;
    }
}
