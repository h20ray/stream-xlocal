<?php

namespace Modules\News\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Modules\News\Enums\NewsPostStatus;
use Modules\News\Models\NewsPost;
use Modules\News\Services\Editor\NewsroomPresenter;
use Modules\Radio\Models\RadioStation;

/**
 * "Semua Berita": the WordPress-style post list with status tabs, search,
 * category and month filters.
 */
class NewsPostIndexController extends Controller
{
    private const PER_PAGE = 20;

    public function __invoke(Request $request, RadioStation $newsStation, NewsroomPresenter $presenter): Response
    {
        Gate::authorize('viewAny', [NewsPost::class, $newsStation]);

        /** @var User $user */
        $user = $request->user();

        $status = $request->string('status')->toString();
        $status = in_array($status, NewsPostStatus::values(), true) ? $status : 'all';
        $search = trim($request->string('search')->toString());
        $categoryId = $request->integer('category') ?: null;
        $month = preg_match('/^\d{4}-\d{2}$/', $request->string('month')->toString()) === 1
            ? $request->string('month')->toString()
            : null;

        $query = NewsPost::query()
            ->forStation($newsStation)
            ->with(['author:id,name', 'categories:id,name'])
            ->when($status === 'all', fn (Builder $q) => $q->where('status', '!=', NewsPostStatus::Trash->value))
            ->when($status !== 'all', fn (Builder $q) => $q->where('status', $status))
            ->when($search !== '', fn (Builder $q) => $q->where('title', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $search).'%'))
            ->when($categoryId, fn (Builder $q) => $q->whereHas('categories', fn (Builder $c) => $c->whereKey($categoryId)))
            ->when($month, fn (Builder $q) => $this->whereMonth($q, (string) $month))
            ->orderByRaw('COALESCE(published_at, created_at) DESC')
            ->orderByDesc('id');

        $posts = $query->paginate(self::PER_PAGE)->withQueryString();
        $isTrashView = $status === NewsPostStatus::Trash->value;

        $rows = [];
        foreach ($posts->items() as $post) {
            $post->setRelation('station', $newsStation);
            $rows[] = $this->row($post, $user, $newsStation, $presenter, $isTrashView);
        }

        return Inertia::render('partner/news/posts/Index', [
            'station' => $presenter->station($newsStation),
            'viewer' => $presenter->viewer($newsStation, $user),
            'posts' => [
                'data' => $rows,
                'meta' => [
                    'current_page' => $posts->currentPage(),
                    'last_page' => $posts->lastPage(),
                    'total' => $posts->total(),
                    'from' => $posts->firstItem(),
                    'to' => $posts->lastItem(),
                ],
                'links' => $posts->linkCollection()->toArray(),
            ],
            'counts' => $this->counts($newsStation),
            'filters' => [
                'status' => $status,
                'search' => $search,
                'category' => $categoryId,
                'month' => $month,
            ],
            'categories' => $presenter->categoryTree($newsStation),
            'months' => $this->months($newsStation),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function row(NewsPost $post, User $user, RadioStation $station, NewsroomPresenter $presenter, bool $isTrashView): array
    {
        $date = $post->published_at ?? $post->updated_at;
        $categoryNames = [];
        foreach ($post->categories as $category) {
            $categoryNames[] = $category->name;
        }

        return [
            'id' => $post->id,
            'title' => $post->title,
            'status' => $post->status->value,
            'status_label' => $post->status->label(),
            'author' => $post->displayAuthor(),
            'categories' => $categoryNames,
            'date' => $date?->toIso8601String(),
            'date_kind' => match (true) {
                $post->status === NewsPostStatus::Published => 'published',
                $post->status === NewsPostStatus::Scheduled => 'scheduled',
                default => 'modified',
            },
            'is_featured' => $post->is_featured,
            'public_url' => $presenter->publicPostUrl($station, $post),
            'can' => $isTrashView
                ? [
                    'update' => false,
                    'delete' => false,
                    'restore' => $user->can('restore', $post),
                    'force_delete' => $user->can('forceDelete', $post),
                ]
                : [
                    'update' => $user->can('update', $post),
                    'delete' => $user->can('delete', $post),
                    'restore' => false,
                    'force_delete' => false,
                ],
        ];
    }

    /**
     * Number of posts per status tab; "all" excludes the trash like WordPress.
     *
     * @return array<string, int>
     */
    private function counts(RadioStation $station): array
    {
        $byStatus = NewsPost::query()
            ->forStation($station)
            ->select('status', DB::raw('count(*) as aggregate'))
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $counts = ['all' => 0];
        foreach (NewsPostStatus::cases() as $case) {
            $counts[$case->value] = (int) ($byStatus[$case->value] ?? 0);

            if ($case !== NewsPostStatus::Trash) {
                $counts['all'] += $counts[$case->value];
            }
        }

        return $counts;
    }

    /**
     * Months that have posts, newest first, as "YYYY-MM".
     *
     * @return list<string>
     */
    private function months(RadioStation $station): array
    {
        $expression = match (DB::connection()->getDriverName()) {
            'sqlite' => "strftime('%Y-%m', COALESCE(published_at, created_at))",
            'pgsql' => "to_char(COALESCE(published_at, created_at), 'YYYY-MM')",
            default => "DATE_FORMAT(COALESCE(published_at, created_at), '%Y-%m')",
        };

        $months = [];
        foreach (NewsPost::query()
            ->forStation($station)
            ->selectRaw($expression.' as month')
            ->distinct()
            ->orderByDesc('month')
            ->limit(240)
            ->pluck('month') as $month) {
            if (is_string($month) && $month !== '') {
                $months[] = $month;
            }
        }

        return $months;
    }

    /**
     * @param  Builder<NewsPost>  $query
     */
    private function whereMonth(Builder $query, string $month): void
    {
        $start = Carbon::createFromFormat('Y-m-d H:i:s', $month.'-01 00:00:00') ?: now()->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $query->where(function (Builder $q) use ($start, $end): void {
            $q->whereBetween('published_at', [$start, $end])
                ->orWhere(fn (Builder $inner) => $inner->whereNull('published_at')->whereBetween('created_at', [$start, $end]));
        });
    }
}
