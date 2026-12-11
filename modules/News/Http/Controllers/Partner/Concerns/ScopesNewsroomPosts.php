<?php

namespace Modules\News\Http\Controllers\Partner\Concerns;

use Modules\News\Models\NewsPost;
use Modules\Radio\Models\RadioStation;

/**
 * Route model binding resolves {newsPost} by id only; every partner action
 * must also check that the post belongs to {newsStation}.
 */
trait ScopesNewsroomPosts
{
    protected function ensurePostBelongsToStation(NewsPost $post, RadioStation $station): void
    {
        abort_unless($post->station_id === $station->id, 404);

        $post->setRelation('station', $station);
    }
}
