<?php

namespace Modules\News\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Modules\News\Http\Controllers\Partner\Concerns\ScopesNewsroomPosts;
use Modules\News\Models\NewsPost;
use Modules\News\Services\Editor\NewsroomPresenter;
use Modules\Radio\Models\RadioStation;

/**
 * "Pratinjau": shows the last saved version of any post (including drafts)
 * to newsroom members only. Authorized by the session and NewsPostPolicy,
 * so the URL is useless to anyone outside the newsroom.
 */
class NewsPostPreviewController extends Controller
{
    use ScopesNewsroomPosts;

    public function __invoke(RadioStation $newsStation, NewsPost $newsPost, NewsroomPresenter $presenter): Response
    {
        $this->ensurePostBelongsToStation($newsPost, $newsStation);
        Gate::authorize('view', $newsPost);

        $newsPost->load(['author:id,name', 'categories:id,name']);

        $categoryNames = [];
        foreach ($newsPost->categories as $category) {
            $categoryNames[] = $category->name;
        }

        return Inertia::render('partner/news/posts/Preview', [
            'station' => $presenter->station($newsStation),
            'post' => [
                'id' => $newsPost->id,
                'title' => $newsPost->title,
                'body' => $newsPost->body,
                'excerpt' => $newsPost->excerpt,
                'status' => $newsPost->status->value,
                'status_label' => $newsPost->status->label(),
                'featured_image_url' => $newsPost->featured_image_url,
                'author' => $newsPost->displayAuthor(),
                'categories' => $categoryNames,
                'published_at' => $newsPost->published_at?->toIso8601String(),
                'public_url' => $presenter->publicPostUrl($newsStation, $newsPost),
            ],
        ]);
    }
}
