<?php

namespace Modules\News\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Modules\News\Enums\NewsPostStatus;
use Modules\News\Models\NewsPost;
use Modules\News\Services\Editor\NewsroomPresenter;
use Modules\Radio\Models\RadioStation;

/**
 * Newsroom home: post counts per status, the viewer's drafts, posts waiting
 * for review (editors only), upcoming scheduled posts, recent publishes,
 * total views and the most-read posts.
 */
class NewsroomDashboardController extends Controller
{
    private const LIST_SIZE = 5;

    public function __invoke(Request $request, RadioStation $newsStation, NewsroomPresenter $presenter): Response
    {
        Gate::authorize('viewAny', [NewsPost::class, $newsStation]);

        /** @var User $user */
        $user = $request->user();
        $managesAllPosts = NewsroomPresenter::managesAllPosts($newsStation, $user);

        $myDrafts = $this->rows(
            $this->query($newsStation)
                ->where('status', NewsPostStatus::Draft->value)
                ->where('author_id', $user->id)
                ->orderByDesc('updated_at'),
            $user, $newsStation, $presenter,
        );

        $pendingReview = $managesAllPosts
            ? $this->rows(
                $this->query($newsStation)
                    ->where('status', NewsPostStatus::Pending->value)
                    ->orderByDesc('updated_at'),
                $user, $newsStation, $presenter,
            )
            : null;

        $scheduled = $this->rows(
            $this->query($newsStation)
                ->where('status', NewsPostStatus::Scheduled->value)
                ->orderBy('published_at'),
            $user, $newsStation, $presenter,
        );

        $recentPublished = $this->rows(
            $this->query($newsStation)
                ->where('status', NewsPostStatus::Published->value)
                ->orderByDesc('published_at'),
            $user, $newsStation, $presenter,
        );

        $mostRead = $this->rows(
            $this->query($newsStation)
                ->where('status', NewsPostStatus::Published->value)
                ->where('view_count', '>', 0)
                ->orderByDesc('view_count'),
            $user, $newsStation, $presenter,
        );

        return Inertia::render('partner/news/Dashboard', [
            'station' => $presenter->station($newsStation),
            'viewer' => $presenter->viewer($newsStation, $user),
            'counts' => $presenter->statusCounts($newsStation),
            'public_url' => $presenter->isPubliclyReachable($newsStation)
                ? $presenter->publicBaseUrl($newsStation)
                : null,
            'my_drafts' => $myDrafts,
            'pending_review' => $pendingReview,
            'scheduled' => $scheduled,
            'recent_published' => $recentPublished,
            'most_read' => $mostRead,
            'total_views' => (int) NewsPost::query()->forStation($newsStation)->where('status', NewsPostStatus::Published->value)->sum('view_count'),
        ]);
    }

    /**
     * @return Builder<NewsPost>
     */
    private function query(RadioStation $station): Builder
    {
        return NewsPost::query()
            ->forStation($station)
            ->with('author:id,name')
            ->limit(self::LIST_SIZE);
    }

    /**
     * @param  Builder<NewsPost>  $query
     * @return list<array{id: int, title: string, status: string, status_label: string, author: string|null, date: string|null, can_edit: bool, public_url: string|null, view_count: int}>
     */
    private function rows(Builder $query, User $user, RadioStation $station, NewsroomPresenter $presenter): array
    {
        $rows = [];

        foreach ($query->get() as $post) {
            $post->setRelation('station', $station);
            $date = $post->status->isPublishedOrScheduled() ? $post->published_at : $post->updated_at;

            $rows[] = [
                'id' => $post->id,
                'title' => $post->title,
                'status' => $post->status->value,
                'status_label' => $post->status->label(),
                'author' => $post->displayAuthor(),
                'date' => $date?->toIso8601String(),
                'can_edit' => $user->can('update', $post),
                'public_url' => $presenter->publicPostUrl($station, $post),
                'view_count' => $post->view_count,
            ];
        }

        return $rows;
    }
}
