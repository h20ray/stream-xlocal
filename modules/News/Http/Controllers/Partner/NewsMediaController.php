<?php

namespace Modules\News\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Modules\News\Models\NewsMedia;
use Modules\News\Models\NewsPost;
use Modules\News\Services\Editor\NewsImageUploader;
use Modules\News\Services\Editor\NewsroomPresenter;
use Modules\Radio\Models\RadioStation;

/**
 * "Pustaka Media": the station's newsroom image library. JSON endpoints
 * used by the media dialog inside the editor.
 */
class NewsMediaController extends Controller
{
    private const PER_PAGE = 40;

    /**
     * Largest accepted upload, in kilobytes (phone photos are 3-8 MB).
     */
    public const MAX_UPLOAD_KB = 12288;

    public function index(Request $request, RadioStation $newsStation): JsonResponse
    {
        Gate::authorize('viewAny', [NewsPost::class, $newsStation]);

        $page = NewsMedia::query()
            ->where('station_id', $newsStation->id)
            ->latest('id')
            ->paginate(self::PER_PAGE);

        $items = [];
        foreach ($page->items() as $media) {
            $items[] = $media->toLibraryItem();
        }

        return response()->json([
            'data' => $items,
            'current_page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
        ]);
    }

    public function store(Request $request, RadioStation $newsStation, NewsImageUploader $uploader): JsonResponse
    {
        Gate::authorize('create', [NewsPost::class, $newsStation]);

        $validated = $request->validate([
            'file' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:'.self::MAX_UPLOAD_KB],
            'alt' => ['nullable', 'string', 'max:255'],
        ], [], [
            'file' => __('news_admin.fields.image'),
        ]);

        /** @var UploadedFile $file */
        $file = $validated['file'];
        /** @var User $user */
        $user = $request->user();

        $media = $uploader->store($newsStation, $file, $user, $validated['alt'] ?? null);

        return response()->json(['data' => $media->toLibraryItem()], 201);
    }

    public function update(Request $request, RadioStation $newsStation, NewsMedia $newsMedia): JsonResponse
    {
        abort_unless($newsMedia->station_id === $newsStation->id, 404);
        Gate::authorize('create', [NewsPost::class, $newsStation]);

        $validated = $request->validate([
            'alt' => ['nullable', 'string', 'max:255'],
        ]);

        $newsMedia->alt = $validated['alt'] ?? null;
        $newsMedia->save();

        return response()->json(['data' => $newsMedia->toLibraryItem()]);
    }

    /**
     * Owners/editors may delete any image; others only their own uploads.
     */
    public function destroy(Request $request, RadioStation $newsStation, NewsMedia $newsMedia, NewsImageUploader $uploader): JsonResponse
    {
        abort_unless($newsMedia->station_id === $newsStation->id, 404);

        /** @var User $user */
        $user = $request->user();

        abort_unless(
            NewsroomPresenter::managesAllPosts($newsStation, $user) || $newsMedia->uploaded_by === $user->id,
            403,
        );

        $uploader->delete($newsMedia);

        return response()->json(['deleted' => true]);
    }
}
