<?php

namespace Modules\News\Http\Controllers\Front;

use Illuminate\Database\Eloquent\Builder;
use Inertia\Response;
use Modules\News\Models\NewsTag;
use Modules\News\Services\Public\PublicNewsQuery;
use Modules\Radio\Models\RadioStation;

/**
 * Tag listing: /{alias}/{newsPath}/tag/{tag}.
 */
class NewsTagController extends NewsTaxonomyController
{
    public function __invoke(RadioStation $newsroomStation, string $newsPath, string $tag): Response
    {
        $model = NewsTag::query()
            ->where('station_id', $newsroomStation->id)
            ->where('slug', $tag)
            ->firstOrFail();

        $query = PublicNewsQuery::for($newsroomStation)
            ->whereHas('tags', fn (Builder $inner) => $inner->where('news_tags.id', $model->id));

        return $this->renderListing(
            $newsroomStation,
            'tag',
            $this->presenter->tag($model, $newsroomStation),
            $query,
        );
    }
}
