<?php

namespace Modules\News\Http\Controllers\Front;

use Illuminate\Database\Eloquent\Builder;
use Inertia\Response;
use Modules\News\Models\NewsCategory;
use Modules\News\Services\Public\PublicNewsQuery;
use Modules\Radio\Models\RadioStation;

/**
 * Category listing: /{alias}/{newsPath}/kategori/{category}.
 */
class NewsCategoryController extends NewsTaxonomyController
{
    public function __invoke(RadioStation $newsroomStation, string $newsPath, string $category): Response
    {
        $model = NewsCategory::query()
            ->where('station_id', $newsroomStation->id)
            ->where('slug', $category)
            ->firstOrFail();

        $query = PublicNewsQuery::for($newsroomStation)
            ->whereHas('categories', fn (Builder $inner) => $inner->where('news_categories.id', $model->id));

        return $this->renderListing(
            $newsroomStation,
            'category',
            $this->presenter->category($model, $newsroomStation),
            $query,
        );
    }
}
