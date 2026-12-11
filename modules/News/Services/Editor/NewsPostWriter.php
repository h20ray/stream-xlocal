<?php

namespace Modules\News\Services\Editor;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\News\Enums\NewsPostStatus;
use Modules\News\Models\NewsPost;
use Modules\News\Models\NewsTag;

/**
 * Writes editor input onto a NewsPost. Content (fillContent + save) is
 * separate from status changes (applyIntent) so the autosave path can reuse
 * the first without ever touching the second.
 *
 * Authorization is the caller's job (NewsPostPolicy).
 */
class NewsPostWriter
{
    /**
     * Copy validated content fields onto the post and persist it together
     * with its categories and tags.
     *
     * @param  array<string, mixed>  $data  validated NewsPostContentRules input
     */
    public function saveContent(NewsPost $post, array $data, bool $mayFeature): NewsPost
    {
        return DB::transaction(function () use ($post, $data, $mayFeature): NewsPost {
            $this->fillContent($post, $data, $mayFeature);
            $post->save();
            $this->syncTaxonomy($post, $data);

            return $post;
        });
    }

    /**
     * Change the post's status for a manual save intent and persist it.
     */
    public function applyIntent(NewsPost $post, string $intent, ?CarbonInterface $publishAt): void
    {
        match ($intent) {
            'publish' => $this->publish($post, $publishAt),
            'submit' => $post->status = NewsPostStatus::Pending,
            default => $this->keepAsDraft($post),
        };

        $post->save();
    }

    /**
     * The status the post would get for "publish" with this date: scheduled
     * for a future date, published otherwise.
     */
    public static function statusForPublishDate(CarbonInterface $publishAt): NewsPostStatus
    {
        return $publishAt->isFuture() ? NewsPostStatus::Scheduled : NewsPostStatus::Published;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function fillContent(NewsPost $post, array $data, bool $mayFeature): void
    {
        foreach (['title', 'excerpt', 'featured_image_url'] as $field) {
            if (array_key_exists($field, $data)) {
                $post->{$field} = $field === 'title'
                    ? trim((string) $data[$field])
                    : (is_string($data[$field]) && trim($data[$field]) !== '' ? trim($data[$field]) : null);
            }
        }

        if (array_key_exists('body', $data)) {
            $post->body = (string) $data['body'];
        }

        if ($mayFeature && array_key_exists('is_featured', $data)) {
            $post->is_featured = (bool) $data['is_featured'];
        }

        $post->slug = $this->resolveSlug($post, is_string($data['slug'] ?? null) ? $data['slug'] : null);
    }

    /**
     * An edited slug always wins. Otherwise the slug follows the title until
     * the post has been published once, so live URLs never change by accident.
     */
    private function resolveSlug(NewsPost $post, ?string $requested): string
    {
        $requested = $requested !== null ? trim($requested) : '';

        if ($requested !== '') {
            return NewsPost::uniqueSlugFor($post->station_id, $requested, $post->id);
        }

        $neverPublished = $post->published_at === null;

        if ($neverPublished || ! $post->slug) {
            return NewsPost::uniqueSlugFor($post->station_id, $post->title !== '' ? $post->title : 'draft', $post->id);
        }

        return $post->slug;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncTaxonomy(NewsPost $post, array $data): void
    {
        if (array_key_exists('category_ids', $data) && is_array($data['category_ids'])) {
            $post->categories()->sync(array_map('intval', $data['category_ids']));
        }

        if (array_key_exists('tags', $data) && is_array($data['tags'])) {
            $tagIds = [];

            foreach ($data['tags'] as $name) {
                $name = trim((string) $name);
                $slug = Str::slug($name);

                if ($name === '' || $slug === '') {
                    continue;
                }

                $tagIds[] = NewsTag::query()->firstOrCreate(
                    ['station_id' => $post->station_id, 'slug' => $slug],
                    ['name' => $name],
                )->id;
            }

            $post->tags()->sync(array_values(array_unique($tagIds)));
        }
    }

    private function publish(NewsPost $post, ?CarbonInterface $publishAt): void
    {
        if ($publishAt === null) {
            $publishAt = $post->status->isPublishedOrScheduled() && $post->published_at !== null
                ? $post->published_at
                : now();
        }

        $post->status = self::statusForPublishDate($publishAt);
        $post->published_at = $publishAt;
    }

    /**
     * "Simpan Draf": a pending post stays in the review queue (WordPress
     * "Save as Pending"); anything else, including a published post switched
     * back, becomes a draft.
     */
    private function keepAsDraft(NewsPost $post): void
    {
        if ($post->status !== NewsPostStatus::Pending) {
            $post->status = NewsPostStatus::Draft;
        }
    }
}
