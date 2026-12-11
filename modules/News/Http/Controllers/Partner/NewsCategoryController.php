<?php

namespace Modules\News\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Modules\News\Models\NewsCategory;
use Modules\News\Services\Editor\NewsroomPresenter;
use Modules\Radio\Models\RadioStation;

/**
 * "Kategori": list, add, rename, re-parent and delete station categories.
 * Owner/editor only (news.manage-categories). Deleting a category keeps its
 * posts (they just lose that category) and moves its children up one level.
 */
class NewsCategoryController extends Controller
{
    public function index(Request $request, RadioStation $newsStation, NewsroomPresenter $presenter): Response
    {
        Gate::authorize('news.manage-categories', $newsStation);

        return Inertia::render('partner/news/Categories', [
            'station' => $presenter->station($newsStation),
            'viewer' => $presenter->viewer($newsStation, $request->user()),
            'categories' => $presenter->categoryTree($newsStation, withCounts: true),
        ]);
    }

    public function store(Request $request, RadioStation $newsStation): RedirectResponse
    {
        Gate::authorize('news.manage-categories', $newsStation);

        $validated = $request->validate($this->rules($newsStation), [], $this->attributes());

        NewsCategory::create([
            'station_id' => $newsStation->id,
            'parent_id' => $validated['parent_id'] ?? null,
            'name' => trim($validated['name']),
            'slug' => $this->uniqueSlug($newsStation, $validated['name']),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('news_admin.flash.category_added', ['name' => trim($validated['name'])])]);

        return back();
    }

    public function update(Request $request, RadioStation $newsStation, NewsCategory $newsCategory): RedirectResponse
    {
        Gate::authorize('news.manage-categories', $newsStation);
        abort_unless($newsCategory->station_id === $newsStation->id, 404);

        $validated = $request->validate($this->rules($newsStation), [], $this->attributes());
        $parentId = $validated['parent_id'] ?? null;

        if ($parentId !== null && $this->wouldCreateLoop($newsCategory, (int) $parentId)) {
            throw ValidationException::withMessages(['parent_id' => __('news_admin.categories.parent_loop')]);
        }

        $newsCategory->name = trim($validated['name']);
        $newsCategory->parent_id = $parentId !== null ? (int) $parentId : null;
        $newsCategory->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('news_admin.flash.category_updated')]);

        return back();
    }

    public function destroy(RadioStation $newsStation, NewsCategory $newsCategory): RedirectResponse
    {
        Gate::authorize('news.manage-categories', $newsStation);
        abort_unless($newsCategory->station_id === $newsStation->id, 404);

        DB::transaction(function () use ($newsCategory): void {
            NewsCategory::query()
                ->where('parent_id', $newsCategory->id)
                ->update(['parent_id' => $newsCategory->parent_id]);

            $newsCategory->delete();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('news_admin.flash.category_deleted', ['name' => $newsCategory->name])]);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(RadioStation $station): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('news_categories', 'id')->where('station_id', $station->id),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function attributes(): array
    {
        return [
            'name' => __('news_admin.categories.name'),
            'parent_id' => __('news_admin.categories.parent'),
        ];
    }

    private function uniqueSlug(RadioStation $station, string $name): string
    {
        $base = Str::slug($name) ?: 'kategori';
        $slug = $base;
        $suffix = 2;

        while (NewsCategory::query()->where('station_id', $station->id)->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    /**
     * True when $parentId is the category itself or one of its descendants.
     */
    private function wouldCreateLoop(NewsCategory $category, int $parentId): bool
    {
        $currentId = $parentId;
        $guard = 0;

        while ($currentId !== 0 && $guard++ < 50) {
            if ($currentId === $category->id) {
                return true;
            }

            $currentId = (int) (NewsCategory::query()->whereKey($currentId)->value('parent_id') ?? 0);
        }

        return false;
    }
}
