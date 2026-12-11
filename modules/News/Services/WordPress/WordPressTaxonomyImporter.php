<?php

namespace Modules\News\Services\WordPress;

use Illuminate\Database\Connection;
use Illuminate\Support\Str;
use Modules\News\Models\NewsCategory;
use Modules\News\Models\NewsTag;
use Modules\Radio\Models\RadioStation;

/**
 * Imports WP categories and (filtered) tags. Both are upserted by
 * (station_id, slug) and returned as term_taxonomy_id => local id maps.
 */
class WordPressTaxonomyImporter
{
    /**
     * @return array<int, int> term_taxonomy_id => news_categories.id
     */
    public function importCategories(Connection $wp, string $prefix, RadioStation $station, WordPressImportResult $result): array
    {
        $rows = $wp->table($prefix.'term_taxonomy as tt')
            ->join($prefix.'terms as t', 't.term_id', '=', 'tt.term_id')
            ->where('tt.taxonomy', 'category')
            ->orderBy('t.name')
            ->get(['tt.term_taxonomy_id', 'tt.term_id', 'tt.parent', 't.name', 't.slug']);

        $byTaxonomyId = [];
        $byTermId = [];

        foreach ($rows as $row) {
            $category = NewsCategory::firstOrNew([
                'station_id' => $station->id,
                'slug' => $this->slug((string) $row->slug, (string) $row->name),
            ]);
            $category->name = WordPressContent::plainText((string) $row->name);
            $category->save();

            $result->categoriesImported++;
            $result->categoriesCreated += $category->wasRecentlyCreated ? 1 : 0;
            $byTaxonomyId[(int) $row->term_taxonomy_id] = $category->id;
            $byTermId[(int) $row->term_id] = $category->id;
        }

        foreach ($rows as $row) {
            $parentId = $byTermId[(int) $row->parent] ?? null;
            $categoryId = $byTaxonomyId[(int) $row->term_taxonomy_id];

            if ($parentId !== $categoryId) {
                NewsCategory::query()->whereKey($categoryId)->update(['parent_id' => $parentId]);
            }
        }

        return $byTaxonomyId;
    }

    /**
     * Import tags used by at least $minTagCount importable posts and not on
     * the deny-list (config news.wordpress.denied_tags).
     *
     * @param  list<string>  $wpStatuses
     * @return array<int, int> term_taxonomy_id => news_tags.id
     */
    public function importTags(
        Connection $wp,
        string $prefix,
        RadioStation $station,
        array $wpStatuses,
        int $minTagCount,
        WordPressImportResult $result,
    ): array {
        $rows = $wp->table($prefix.'term_taxonomy as tt')
            ->join($prefix.'terms as t', 't.term_id', '=', 'tt.term_id')
            ->join($prefix.'term_relationships as tr', 'tr.term_taxonomy_id', '=', 'tt.term_taxonomy_id')
            ->join($prefix.'posts as p', 'p.ID', '=', 'tr.object_id')
            ->where('tt.taxonomy', 'post_tag')
            ->where('p.post_type', 'post')
            ->whereIn('p.post_status', $wpStatuses)
            ->groupBy('tt.term_taxonomy_id', 't.name', 't.slug')
            ->selectRaw('tt.term_taxonomy_id, t.name, t.slug, COUNT(DISTINCT p.ID) as usage_count')
            ->get();

        $denied = array_map(
            fn (string $tag): string => Str::lower(trim($tag)),
            (array) config('news.wordpress.denied_tags', []),
        );

        $deniedSlugs = array_map(fn (string $tag): string => Str::slug($tag), $denied);
        $map = [];

        foreach ($rows as $row) {
            $name = WordPressContent::plainText((string) $row->name);
            $slug = $this->slug((string) $row->slug, $name);

            if (in_array(Str::lower($name), $denied, true) || in_array($slug, $deniedSlugs, true)) {
                $result->tagsDenied++;

                continue;
            }

            if ((int) $row->usage_count < $minTagCount) {
                $result->tagsBelowMinCount++;

                continue;
            }

            $tag = NewsTag::firstOrNew(['station_id' => $station->id, 'slug' => $slug]);
            $tag->name = $name;
            $tag->save();

            $result->tagsImported++;
            $result->tagsCreated += $tag->wasRecentlyCreated ? 1 : 0;
            $map[(int) $row->term_taxonomy_id] = $tag->id;
        }

        return $map;
    }

    private function slug(string $wpSlug, string $name): string
    {
        $slug = Str::slug(urldecode($wpSlug));

        return $slug !== '' ? $slug : (Str::slug(WordPressContent::plainText($name)) ?: 'term');
    }
}
