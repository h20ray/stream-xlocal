<?php

namespace Modules\News\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Modules\News\Models\NewsPost;
use Modules\News\Models\NewsTag;
use Modules\Radio\Models\RadioStation;

/**
 * Tag suggestions for the "Tag" box while typing (most used first).
 */
class NewsTagSearchController extends Controller
{
    public function __invoke(Request $request, RadioStation $newsStation): JsonResponse
    {
        Gate::authorize('viewAny', [NewsPost::class, $newsStation]);

        $term = trim($request->string('q')->toString());

        if (mb_strlen($term) < 2) {
            return response()->json(['data' => []]);
        }

        $names = [];
        foreach (NewsTag::query()
            ->where('station_id', $newsStation->id)
            ->where('name', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%')
            ->withCount('posts')
            ->orderByDesc('posts_count')
            ->limit(10)
            ->pluck('name') as $name) {
            $names[] = (string) $name;
        }

        return response()->json(['data' => $names]);
    }
}
