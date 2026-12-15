<?php

namespace Modules\News\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ListReturnUrl;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Modules\News\Enums\NewsPostStatus;
use Modules\News\Http\Controllers\Partner\Concerns\ScopesNewsroomPosts;
use Modules\News\Http\Requests\SaveNewsPostRequest;
use Modules\News\Models\NewsPost;
use Modules\News\Services\Editor\NewsPostWriter;
use Modules\News\Services\Editor\NewsroomPresenter;
use Modules\Radio\Models\RadioStation;

/**
 * "Tambah Berita Baru" / "Sunting Berita": the classic two-column editor.
 */
class NewsPostEditorController extends Controller
{
    use ScopesNewsroomPosts;

    public function __construct(
        private readonly NewsroomPresenter $presenter,
        private readonly NewsPostWriter $writer,
    ) {}

    public function create(Request $request, RadioStation $newsStation): Response
    {
        Gate::authorize('create', [NewsPost::class, $newsStation]);

        $post = new NewsPost(['station_id' => $newsStation->id, 'author_id' => $request->user()?->id]);
        $post->setRelation('station', $newsStation);

        return $this->render($request, $newsStation, $post);
    }

    public function store(SaveNewsPostRequest $request, RadioStation $newsStation): RedirectResponse
    {
        Gate::authorize('create', [NewsPost::class, $newsStation]);

        /** @var User $user */
        $user = $request->user();

        $post = new NewsPost([
            'station_id' => $newsStation->id,
            'author_id' => $user->id,
            'status' => NewsPostStatus::Draft,
        ]);
        $post->setRelation('station', $newsStation);

        $this->authorizeIntent($user, $post, $request->intent());
        $this->save($request, $post, $newsStation, $user);

        Inertia::flash('toast', ['type' => 'success', 'message' => $this->savedMessage($post)]);

        return to_route('partner.news.posts.edit', ['newsStation' => $newsStation->id, 'newsPost' => $post->id]);
    }

    public function edit(Request $request, RadioStation $newsStation, NewsPost $newsPost): Response|RedirectResponse
    {
        $this->ensurePostBelongsToStation($newsPost, $newsStation);
        Gate::authorize('view', $newsPost);

        if ($newsPost->status === NewsPostStatus::Trash) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('news_admin.flash.trashed_not_editable')]);

            return to_route('partner.news.posts.index', ['newsStation' => $newsStation->id, 'status' => 'trash']);
        }

        return $this->render($request, $newsStation, $newsPost);
    }

    public function update(SaveNewsPostRequest $request, RadioStation $newsStation, NewsPost $newsPost): RedirectResponse
    {
        $this->ensurePostBelongsToStation($newsPost, $newsStation);
        Gate::authorize('update', $newsPost);
        abort_if($newsPost->status === NewsPostStatus::Trash, 403);

        /** @var User $user */
        $user = $request->user();

        $this->authorizeIntent($user, $newsPost, $request->intent());
        $this->save($request, $newsPost, $newsStation, $user);

        Inertia::flash('toast', ['type' => 'success', 'message' => $this->savedMessage($newsPost)]);

        return back();
    }

    private function authorizeIntent(User $user, NewsPost $post, string $intent): void
    {
        match ($intent) {
            SaveNewsPostRequest::INTENT_PUBLISH => Gate::forUser($user)->authorize('publish', $post),
            SaveNewsPostRequest::INTENT_SUBMIT => Gate::forUser($user)->authorize('submitForReview', $post),
            default => $post->status->isPublishedOrScheduled()
                // Switching a live post back to draft takes it offline: publishers only.
                ? Gate::forUser($user)->authorize('publish', $post)
                : null,
        };
    }

    private function save(SaveNewsPostRequest $request, NewsPost $post, RadioStation $station, User $user): void
    {
        DB::transaction(function () use ($request, $post, $station, $user): void {
            $this->writer->saveContent($post, $request->validated(), NewsroomPresenter::managesAllPosts($station, $user));
            $this->writer->applyIntent($post, $request->intent(), $request->publishAt());
        });
    }

    private function savedMessage(NewsPost $post): string
    {
        return match ($post->status) {
            NewsPostStatus::Published => __('news_admin.flash.published'),
            NewsPostStatus::Scheduled => __('news_admin.flash.scheduled', [
                'date' => $post->published_at?->translatedFormat('j F Y H:i') ?? '',
            ]),
            NewsPostStatus::Pending => __('news_admin.flash.submitted'),
            default => __('news_admin.flash.draft_saved'),
        };
    }

    private function render(Request $request, RadioStation $station, NewsPost $post): Response
    {
        /** @var User $user */
        $user = $request->user();
        $exists = $post->exists;

        if ($exists) {
            $post->load(['author:id,name', 'categories:id', 'tags:id,name']);
        }

        $categoryIds = [];
        $tagNames = [];
        if ($exists) {
            foreach ($post->categories as $category) {
                $categoryIds[] = $category->id;
            }
            foreach ($post->tags as $tag) {
                $tagNames[] = $tag->name;
            }
        }

        $timezone = (string) config('app.timezone');

        return Inertia::render('partner/news/posts/Editor', [
            'station' => $this->presenter->station($station),
            'viewer' => $this->presenter->viewer($station, $user),
            'post' => $exists ? [
                'id' => $post->id,
                'title' => $post->title,
                'slug' => $post->slug,
                'body' => $post->body,
                'excerpt' => $post->excerpt,
                'status' => $post->status->value,
                'status_label' => $post->status->label(),
                'is_featured' => $post->is_featured,
                'featured_image_url' => $post->featured_image_url,
                'published_at' => $post->published_at instanceof CarbonInterface
                    ? $post->published_at->copy()->setTimezone($timezone)->format(SaveNewsPostRequest::DATE_FORMAT)
                    : null,
                'author' => $post->displayAuthor(),
                'updated_at' => $post->updated_at?->toIso8601String(),
                'public_url' => $this->presenter->publicPostUrl($station, $post),
                'category_ids' => $categoryIds,
                'tags' => $tagNames,
            ] : null,
            'can' => [
                'update' => $exists ? $user->can('update', $post) : true,
                'publish' => $user->can('publish', $post),
                'submit_for_review' => $exists ? $user->can('submitForReview', $post) : true,
                'delete' => $exists && $user->can('delete', $post),
                'feature' => NewsroomPresenter::managesAllPosts($station, $user),
                'manage_categories' => Gate::forUser($user)->allows('news.manage-categories', $station),
            ],
            'categories' => $this->presenter->categoryTree($station),
            'publicBaseUrl' => $this->presenter->publicBaseUrl($station),
            'timezone' => $timezone,
            'backUrl' => ListReturnUrl::resolve(
                $request,
                'partner.news.posts.'.$station->id,
                route('partner.news.posts.index', ['newsStation' => $station->id]),
            ),
        ]);
    }
}
