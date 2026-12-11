<?php

namespace Modules\News\Services\WordPress;

use Illuminate\Database\Connection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\News\Enums\NewsPostStatus;
use Modules\News\Models\NewsPost;
use Modules\Radio\Models\RadioStation;
use stdClass;
use Throwable;

/**
 * Imports WordPress posts (post_type=post) into news_posts.
 *
 * Idempotent: rows are matched on (station_id, legacy_wp_id), so re-running
 * picks up new and changed posts (delta import). WordPress is the source of
 * truth for imported fields on every run; byline/author_id are only set when
 * the post is first created. Everything runs in one transaction on the app
 * connection; a dry run rolls it back so counts are exact but nothing stays.
 */
class WordPressImporter
{
    /**
     * WordPress post_status => newsroom status.
     *
     * @var array<string, NewsPostStatus>
     */
    private const STATUS_MAP = [
        'publish' => NewsPostStatus::Published,
        'future' => NewsPostStatus::Scheduled,
        'draft' => NewsPostStatus::Draft,
        'pending' => NewsPostStatus::Pending,
    ];

    private const CHUNK_SIZE = 200;

    public function __construct(private WordPressTaxonomyImporter $taxonomies) {}

    public function import(RadioStation $station, WordPressImportOptions $options): WordPressImportResult
    {
        $wp = DB::connection($options->connection);
        $result = new WordPressImportResult;

        DB::beginTransaction();

        try {
            $this->run($wp, $station, $options, $result);
        } catch (Throwable $exception) {
            DB::rollBack();

            throw $exception;
        }

        $options->dryRun ? DB::rollBack() : DB::commit();

        return $result;
    }

    private function run(Connection $wp, RadioStation $station, WordPressImportOptions $options, WordPressImportResult $result): void
    {
        $prefix = $options->prefix;
        $wpStatuses = array_keys(self::STATUS_MAP);
        $permalink = $this->permalinkTemplate($wp, $prefix);

        $categoryMap = $this->taxonomies->importCategories($wp, $prefix, $station, $result);
        $tagMap = $this->taxonomies->importTags($wp, $prefix, $station, $wpStatuses, $options->minTagCount, $result);

        $wp->table($prefix.'posts')
            ->where('post_type', 'post')
            ->whereIn('post_status', $wpStatuses)
            ->select(['ID', 'post_title', 'post_name', 'post_content', 'post_excerpt', 'post_status', 'post_date'])
            ->chunkById(self::CHUNK_SIZE, function (Collection $posts) use ($wp, $station, $options, $result, $permalink, $categoryMap, $tagMap): void {
                $ids = array_values($posts->pluck('ID')->map(fn ($id): int => (int) $id)->all());
                $meta = $this->postMeta($wp, $options->prefix, $ids);
                $images = $this->featuredImages($wp, $options->prefix, $meta);
                $terms = $this->termIds($wp, $options->prefix, $ids);

                foreach ($posts as $row) {
                    $id = (int) $row->ID;

                    $this->importPost(
                        $station,
                        $row,
                        $options,
                        $result,
                        $permalink,
                        $images[(int) ($meta[$id]['_thumbnail_id'] ?? 0)] ?? null,
                        ($meta[$id]['featured'] ?? '0') === '1',
                        array_values(array_unique(array_filter(array_map(fn (int $tt): ?int => $categoryMap[$tt] ?? null, $terms[$id] ?? [])))),
                        array_values(array_unique(array_filter(array_map(fn (int $tt): ?int => $tagMap[$tt] ?? null, $terms[$id] ?? [])))),
                    );
                }
            }, 'ID', 'ID');
    }

    /**
     * @param  list<int>  $categoryIds
     * @param  list<int>  $tagIds
     */
    private function importPost(
        RadioStation $station,
        stdClass $row,
        WordPressImportOptions $options,
        WordPressImportResult $result,
        string $permalink,
        ?string $featuredImageUrl,
        bool $isFeatured,
        array $categoryIds,
        array $tagIds,
    ): void {
        $title = WordPressContent::plainText((string) $row->post_title);
        $body = WordPressContent::toHtml((string) $row->post_content);

        if ($title === '' && $body === '') {
            $result->postsSkipped++;

            return;
        }

        $wpId = (int) $row->ID;
        $status = self::STATUS_MAP[(string) $row->post_status];
        $isLive = $status->isPublishedOrScheduled();
        $wpSlug = Str::slug(urldecode((string) $row->post_name));

        $post = NewsPost::query()
            ->where('station_id', $station->id)
            ->where('legacy_wp_id', $wpId)
            ->first() ?? new NewsPost([
                'station_id' => $station->id,
                'legacy_wp_id' => $wpId,
                'author_id' => null,
                'byline' => $options->byline,
            ]);

        $wpExcerpt = WordPressContent::plainText((string) $row->post_excerpt);

        $post->fill([
            'title' => $title !== '' ? $title : Str::limit(WordPressContent::plainText($body), 120),
            'slug' => NewsPost::uniqueSlugFor($station->id, $wpSlug !== '' ? $wpSlug : $title, $post->id),
            'excerpt' => $wpExcerpt !== '' ? $wpExcerpt : WordPressContent::excerpt($body),
            'body' => $body,
            'status' => $status,
            'is_featured' => $isFeatured,
            'featured_image_url' => $featuredImageUrl,
            'published_at' => $isLive ? $this->toInstant((string) $row->post_date, $options->timezone) : null,
            'legacy_url' => $isLive && $wpSlug !== '' ? $this->legacyUrl($permalink, $wpId, (string) $row->post_name) : null,
        ]);

        $isNew = ! $post->exists;
        $post->save();

        $relationChanges = $post->categories()->sync($categoryIds);
        $tagChanges = $post->tags()->sync($tagIds);
        $relationsChanged = array_filter([...$relationChanges, ...$tagChanges]) !== [];

        if ($featuredImageUrl === null) {
            $result->featuredImagesMissing++;
        }

        if ($isNew) {
            $result->postsCreated++;
        } elseif ($post->wasChanged() || $relationsChanged) {
            $result->postsUpdated++;
        } else {
            $result->postsUnchanged++;
        }
    }

    /**
     * @param  list<int>  $postIds
     * @return array<int, array<string, string>> post id => [meta_key => meta_value]
     */
    private function postMeta(Connection $wp, string $prefix, array $postIds): array
    {
        $meta = [];

        $rows = $wp->table($prefix.'postmeta')
            ->whereIn('post_id', $postIds)
            ->whereIn('meta_key', ['_thumbnail_id', 'featured'])
            ->orderBy('meta_id')
            ->get(['post_id', 'meta_key', 'meta_value']);

        foreach ($rows as $row) {
            $meta[(int) $row->post_id][(string) $row->meta_key] = trim((string) $row->meta_value);
        }

        return $meta;
    }

    /**
     * Featured image URL per attachment id: _wp_attached_file joined to the
     * media base URL (reliable in the USM Jaya data), else the attachment guid.
     *
     * @param  array<int, array<string, string>>  $meta
     * @return array<int, string>
     */
    private function featuredImages(Connection $wp, string $prefix, array $meta): array
    {
        $attachmentIds = array_values(array_unique(array_filter(array_map(
            fn (array $postMeta): int => (int) ($postMeta['_thumbnail_id'] ?? 0),
            $meta,
        ))));

        if ($attachmentIds === []) {
            return [];
        }

        $baseUrl = rtrim((string) config('news.wordpress.media_base_url'), '/').'/';
        $files = $wp->table($prefix.'postmeta')
            ->whereIn('post_id', $attachmentIds)
            ->where('meta_key', '_wp_attached_file')
            ->pluck('meta_value', 'post_id');
        $guids = $wp->table($prefix.'posts')
            ->whereIn('ID', $attachmentIds)
            ->where('post_type', 'attachment')
            ->pluck('guid', 'ID');

        $urls = [];

        foreach ($attachmentIds as $attachmentId) {
            $file = trim((string) ($files[$attachmentId] ?? ''));
            $guid = trim((string) ($guids[$attachmentId] ?? ''));

            if ($file !== '') {
                $urls[$attachmentId] = Str::startsWith($file, ['http://', 'https://']) ? $file : $baseUrl.ltrim($file, '/');
            } elseif (Str::startsWith($guid, ['http://', 'https://'])) {
                $urls[$attachmentId] = $guid;
            }
        }

        return $urls;
    }

    /**
     * @param  list<int>  $postIds
     * @return array<int, list<int>> post id => term_taxonomy ids
     */
    private function termIds(Connection $wp, string $prefix, array $postIds): array
    {
        $terms = [];

        $rows = $wp->table($prefix.'term_relationships')
            ->whereIn('object_id', $postIds)
            ->get(['object_id', 'term_taxonomy_id']);

        foreach ($rows as $row) {
            $terms[(int) $row->object_id][] = (int) $row->term_taxonomy_id;
        }

        return $terms;
    }

    /**
     * "home" option + permalink_structure, e.g. https://site/usmjaya/%postname%/.
     */
    private function permalinkTemplate(Connection $wp, string $prefix): string
    {
        $options = $wp->table($prefix.'options')
            ->whereIn('option_name', ['home', 'permalink_structure'])
            ->pluck('option_value', 'option_name');

        $home = rtrim((string) ($options['home'] ?? ''), '/');
        $structure = (string) ($options['permalink_structure'] ?? '');

        return $structure === '' ? $home.'/?p=%post_id%' : $home.'/'.ltrim($structure, '/');
    }

    private function legacyUrl(string $template, int $wpId, string $postName): string
    {
        $url = str_replace(['%postname%', '%post_id%'], [$postName, (string) $wpId], $template);

        // Date/category tokens are not resolved here; fall back to ?p=ID,
        // which WordPress always redirects to the canonical permalink.
        if (preg_match('/%[a-z_]+%/', $url)) {
            return Str::before($template, '/%').'/?p='.$wpId;
        }

        return $url;
    }

    /**
     * WP post_date read as wall-clock time in $timezone, returned in UTC.
     * NewsPost converts it to the app timezone when storing.
     */
    private function toInstant(string $wpDate, string $timezone): ?Carbon
    {
        if ($wpDate === '' || str_starts_with($wpDate, '0000-00-00')) {
            return null;
        }

        return Carbon::createFromFormat('Y-m-d H:i:s', $wpDate, $timezone)?->utc();
    }
}
