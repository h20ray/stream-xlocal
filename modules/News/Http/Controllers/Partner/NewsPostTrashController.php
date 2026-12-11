<?php

namespace Modules\News\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Modules\News\Enums\NewsPostStatus;
use Modules\News\Http\Controllers\Partner\Concerns\ScopesNewsroomPosts;
use Modules\News\Models\NewsPost;
use Modules\Radio\Models\RadioStation;

/**
 * "Buang ke Tong Sampah", "Pulihkan" and "Hapus Permanen".
 */
class NewsPostTrashController extends Controller
{
    use ScopesNewsroomPosts;

    public function trash(RadioStation $newsStation, NewsPost $newsPost): RedirectResponse
    {
        $this->ensurePostBelongsToStation($newsPost, $newsStation);
        Gate::authorize('delete', $newsPost);

        $newsPost->status = NewsPostStatus::Trash;
        $newsPost->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('news_admin.flash.trashed', ['title' => $this->title($newsPost)])]);

        return to_route('partner.news.posts.index', ['newsStation' => $newsStation->id]);
    }

    /**
     * Restored posts come back as drafts (WordPress 5.6+ behaviour), so a
     * restore never puts anything back online by itself.
     */
    public function restore(RadioStation $newsStation, NewsPost $newsPost): RedirectResponse
    {
        $this->ensurePostBelongsToStation($newsPost, $newsStation);
        Gate::authorize('restore', $newsPost);

        $newsPost->status = NewsPostStatus::Draft;
        $newsPost->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('news_admin.flash.restored', ['title' => $this->title($newsPost)])]);

        return back();
    }

    public function destroy(RadioStation $newsStation, NewsPost $newsPost): RedirectResponse
    {
        $this->ensurePostBelongsToStation($newsPost, $newsStation);
        Gate::authorize('forceDelete', $newsPost);
        abort_unless($newsPost->status === NewsPostStatus::Trash, 403);

        $title = $this->title($newsPost);
        $newsPost->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('news_admin.flash.deleted', ['title' => $title])]);

        return back();
    }

    private function title(NewsPost $post): string
    {
        return $post->title !== '' ? $post->title : __('news_admin.posts.untitled');
    }
}
