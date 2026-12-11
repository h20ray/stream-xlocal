<?php

namespace Modules\News\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Modules\News\Enums\NewsPostStatus;
use Modules\News\Http\Controllers\Partner\Concerns\ScopesNewsroomPosts;
use Modules\News\Http\Requests\AutosaveNewsPostRequest;
use Modules\News\Models\NewsPost;
use Modules\News\Services\Editor\NewsPostWriter;
use Modules\News\Services\Editor\NewsroomPresenter;
use Modules\Radio\Models\RadioStation;

/**
 * Background autosave from the editor (every ~20 s and on blur).
 *
 * Safety rules:
 *  - only content is written; status and published_at are never touched;
 *  - only draft and pending posts are autosaved. Published and scheduled
 *    posts answer 409, so their live content changes only when the user
 *    presses "Perbarui".
 */
class NewsPostAutosaveController extends Controller
{
    use ScopesNewsroomPosts;

    public function __construct(private readonly NewsPostWriter $writer) {}

    /**
     * First autosave of a new post: creates it as a draft.
     */
    public function store(AutosaveNewsPostRequest $request, RadioStation $newsStation): JsonResponse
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

        $this->writer->saveContent($post, $request->validated(), NewsroomPresenter::managesAllPosts($newsStation, $user));

        return $this->saved($post, 201);
    }

    public function update(AutosaveNewsPostRequest $request, RadioStation $newsStation, NewsPost $newsPost): JsonResponse
    {
        $this->ensurePostBelongsToStation($newsPost, $newsStation);
        Gate::authorize('update', $newsPost);

        if (! $newsPost->status->isEditableByContributor()) {
            return response()->json(['message' => __('news_admin.autosave.not_draft')], 409);
        }

        /** @var User $user */
        $user = $request->user();

        $this->writer->saveContent($newsPost, $request->validated(), NewsroomPresenter::managesAllPosts($newsStation, $user));

        return $this->saved($newsPost, 200);
    }

    private function saved(NewsPost $post, int $status): JsonResponse
    {
        return response()->json([
            'id' => $post->id,
            'slug' => $post->slug,
            'status' => $post->status->value,
            'saved_at' => $post->updated_at?->toIso8601String(),
        ], $status);
    }
}
