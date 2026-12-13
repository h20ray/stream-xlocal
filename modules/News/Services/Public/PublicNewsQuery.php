<?php

namespace Modules\News\Services\Public;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Modules\News\Models\NewsPost;
use Modules\Radio\Models\RadioStation;

/**
 * The base query for everything readers see: a station's publicly visible
 * posts, newest first, with categories loaded for post cards.
 */
final class PublicNewsQuery
{
    /**
     * @return Builder<NewsPost>
     */
    public static function for(RadioStation $station): Builder
    {
        return NewsPost::query()
            ->forStation($station)
            ->publiclyVisible()
            ->with(['categories' => fn (Relation $query) => $query->orderBy('sort')->orderBy('name')])
            ->orderByDesc('published_at')
            ->orderByDesc('id');
    }

    /**
     * Narrow the query to posts whose title or excerpt contains $term.
     *
     * @param  Builder<NewsPost>  $query
     * @return Builder<NewsPost>
     */
    public static function search(Builder $query, string $term): Builder
    {
        // Typed % and _ match literally; '!' is the escape on every driver.
        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';

        return $query->where(function (Builder $inner) use ($like): void {
            $inner->whereRaw("title like ? escape '!'", [$like])
                ->orWhereRaw("excerpt like ? escape '!'", [$like]);
        });
    }
}
