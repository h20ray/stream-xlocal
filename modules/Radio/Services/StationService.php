<?php

namespace Modules\Radio\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Modules\Radio\Contracts\ProviderContract;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Models\RadioTaxonomy;

class StationService
{
    public function __construct(
        protected ProviderContract $provider,
        protected StationRevisionService $revisionService,
        protected UrlNormalizationService $urlNormalizer
    ) {}

    /**
     * Create a new radio station.
     */
    public function create(array $data): RadioStation
    {
        if (! empty($data['stream_url'])) {
            $data['stream_url'] = $this->urlNormalizer->normalizeStreamUrl($data['stream_url']);
        }

        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        // Ensure unique slug (include trashed to avoid UNIQUE constraint violation)
        $originalSlug = $data['slug'];
        $count = 1;
        while (RadioStation::withTrashed()->where('slug', $data['slug'])->exists()) {
            $data['slug'] = $originalSlug.'-'.$count++;
        }

        unset($data['logo'], $data['banner'], $data['cover'], $data['pwa_icon'], $data['remove_pwa_icon']);
        $collections = $data['collections'] ?? null;
        $isPremium = isset($data['is_premium']) ? (bool) $data['is_premium'] : false;
        $isVerified = isset($data['is_verified']) ? (bool) $data['is_verified'] : false;
        $premiumStartsAt = $data['premium_starts_at'] ?? null;
        $premiumEndsAt = $data['premium_ends_at'] ?? null;
        $verifiedStartsAt = $data['verified_starts_at'] ?? null;
        $verifiedEndsAt = $data['verified_ends_at'] ?? null;

        unset($data['collections'], $data['is_premium'], $data['is_verified'], $data['premium_starts_at'], $data['premium_ends_at'], $data['verified_starts_at'], $data['verified_ends_at']);

        // Title text-effects are a premium-only feature. Never persist them for
        // non-premium stations so they cannot leak if the promotion lapses later.
        if (! $isPremium && isset($data['settings_json']) && is_array($data['settings_json'])) {
            unset(
                $data['settings_json']['title_effect'],
                $data['settings_json']['title_effect_trigger'],
            );
        }

        $fillable = (new RadioStation)->getFillable();
        $createData = array_intersect_key($data, array_flip($fillable));
        $station = RadioStation::create($createData);

        if ($isPremium) {
            $station->promotions()->create([
                'type' => 'premium',
                'starts_at' => ! empty($premiumStartsAt) ? Carbon::parse($premiumStartsAt)->startOfDay() : now()->startOfDay(),
                'ends_at' => ! empty($premiumEndsAt) ? Carbon::parse($premiumEndsAt)->endOfDay() : null,
            ]);
        }

        if ($isVerified) {
            $station->promotions()->create([
                'type' => 'verified',
                'starts_at' => ! empty($verifiedStartsAt) ? Carbon::parse($verifiedStartsAt)->startOfDay() : now()->startOfDay(),
                'ends_at' => ! empty($verifiedEndsAt) ? Carbon::parse($verifiedEndsAt)->endOfDay() : null,
            ]);
        }

        $this->syncTaxonomiesAndCollections($station, array_merge($data, ['collections' => $collections]));

        // Save initial revision and log audit action
        $this->revisionService->saveRevision($station);
        $this->revisionService->logAction('station.created', $station, null, $station->only(['name', 'stream_url', 'provider', 'status']));

        return $station;
    }

    /**
     * Update an existing radio station.
     */
    public function update(RadioStation $station, array $data): bool
    {
        if (! empty($data['stream_url'])) {
            $data['stream_url'] = $this->urlNormalizer->normalizeStreamUrl($data['stream_url']);
        }

        if (isset($data['name']) && (! isset($data['slug']) || empty($data['slug']))) {
            $data['slug'] = Str::slug($data['name']);
        }

        if (isset($data['slug']) && $data['slug'] !== $station->slug) {
            $originalSlug = $data['slug'];
            $count = 1;
            while (RadioStation::withTrashed()->where('slug', $data['slug'])->where('id', '!=', $station->id)->exists()) {
                $data['slug'] = $originalSlug.'-'.$count++;
            }
        }

        unset($data['logo'], $data['banner'], $data['cover'], $data['remove_logo'], $data['remove_banner'], $data['remove_cover'], $data['pwa_icon'], $data['remove_pwa_icon']);
        $collections = $data['collections'] ?? null;
        unset($data['collections']);

        $isPremium = isset($data['is_premium']) ? (bool) $data['is_premium'] : null;
        $isVerified = isset($data['is_verified']) ? (bool) $data['is_verified'] : null;
        $premiumStartsAt = array_key_exists('premium_starts_at', $data) ? $data['premium_starts_at'] : null;
        $premiumEndsAt = array_key_exists('premium_ends_at', $data) ? $data['premium_ends_at'] : null;
        $verifiedStartsAt = array_key_exists('verified_starts_at', $data) ? $data['verified_starts_at'] : null;
        $verifiedEndsAt = array_key_exists('verified_ends_at', $data) ? $data['verified_ends_at'] : null;
        $customSlug = isset($data['custom_slug']) ? $data['custom_slug'] : null;
        unset($data['is_premium'], $data['is_verified'], $data['premium_starts_at'], $data['premium_ends_at'], $data['verified_starts_at'], $data['verified_ends_at'], $data['custom_slug']);

        // Premium-only text-effect settings must not survive on non-premium
        // stations, otherwise a lapsed premium keeps rendering the effect.
        if ($isPremium === false) {
            $settings = $data['settings_json'] ?? ($station->settings_json ?? []);

            if (is_array($settings)) {
                unset($settings['title_effect'], $settings['title_effect_trigger']);
                $data['settings_json'] = $settings;
            }
        }

        // The admin station form rebuilds settings_json from its own fields.
        // Keep the newsroom settings (managed by the News module) when the
        // incoming payload does not carry them.
        if (isset($data['settings_json']) && is_array($data['settings_json'])
            && ! array_key_exists('newsroom', $data['settings_json'])
            && isset($station->settings_json['newsroom'])) {
            $data['settings_json']['newsroom'] = $station->settings_json['newsroom'];
        }

        $oldValues = $station->only(['name', 'stream_url', 'provider', 'status', 'settings_json']);

        $fillable = (new RadioStation)->getFillable();
        $updateData = array_intersect_key($data, array_flip($fillable));
        $updated = $station->update($updateData);

        if ($customSlug !== null) {
            if (! empty($customSlug)) {
                $station->routeAlias()->updateOrCreate(
                    ['model_type' => $station->getMorphClass(), 'model_id' => $station->id],
                    ['alias' => $customSlug]
                );
            } else {
                $station->routeAlias()->delete();
            }
        }

        if ($isPremium !== null) {
            if ($isPremium) {
                $station->promotions()->updateOrCreate(
                    ['type' => 'premium'],
                    [
                        'starts_at' => ! empty($premiumStartsAt) ? Carbon::parse($premiumStartsAt)->startOfDay() : now()->startOfDay(),
                        'ends_at' => ! empty($premiumEndsAt) ? Carbon::parse($premiumEndsAt)->endOfDay() : null,
                    ]
                );
            } else {
                $station->promotions()->where('type', 'premium')->delete();
            }
        }

        if ($isVerified !== null) {
            if ($isVerified) {
                $station->promotions()->updateOrCreate(
                    ['type' => 'verified'],
                    [
                        'starts_at' => ! empty($verifiedStartsAt) ? Carbon::parse($verifiedStartsAt)->startOfDay() : now()->startOfDay(),
                        'ends_at' => ! empty($verifiedEndsAt) ? Carbon::parse($verifiedEndsAt)->endOfDay() : null,
                    ]
                );
            } else {
                $station->promotions()->where('type', 'verified')->delete();
            }
        }

        $this->syncTaxonomiesAndCollections($station, array_merge($data, ['collections' => $collections]));

        // Save revision and log audit action
        $this->revisionService->saveRevision($station);
        $this->revisionService->logAction(
            'station.updated',
            $station,
            $oldValues,
            $station->only(['name', 'stream_url', 'provider', 'status', 'settings_json'])
        );

        return $updated;
    }

    /**
     * Duplicate a station as a draft.
     */
    public function duplicate(RadioStation $station): RadioStation
    {
        $replica = $station->replicate();
        $replica->name = $station->name.' (Copy)';
        $replica->slug = Str::slug($replica->name);
        $replica->status = 'draft';

        // Ensure unique slug
        $originalSlug = $replica->slug;
        $count = 1;
        while (RadioStation::withTrashed()->where('slug', $replica->slug)->exists()) {
            $replica->slug = $originalSlug.'-'.$count++;
        }

        $replica->save();

        // Duplicate taxonomy and collection relationships
        $replica->taxonomies()->sync($station->taxonomies->pluck('id')->toArray());
        $replica->collections()->sync($station->collections->pluck('id')->toArray());

        // Save initial revision and log audit action
        $this->revisionService->saveRevision($replica);
        $this->revisionService->logAction('station.created', $replica, null, $replica->only(['name', 'stream_url', 'provider', 'status']));

        return $replica;
    }

    /**
     * Delete a station.
     */
    public function delete(RadioStation $station): bool
    {
        $oldValues = $station->only(['name', 'stream_url', 'provider']);
        $deleted = $station->delete();

        if ($deleted) {
            $this->revisionService->logAction('station.deleted', null, $oldValues, null);
        }

        return $deleted;
    }

    /**
     * Sync taxonomy and collection relations for a station.
     */
    protected function syncTaxonomiesAndCollections(RadioStation $station, array $data): void
    {
        $hasTaxonomyChanges = false;
        $existingGrouped = $station->taxonomies->groupBy('type');

        // 1. Category
        if (array_key_exists('category_id', $data)) {
            $hasTaxonomyChanges = true;
            $categoryIds = ! empty($data['category_id']) ? [(int) $data['category_id']] : [];
        } else {
            $categoryIds = $existingGrouped->get('category')?->pluck('id')->all() ?? [];
        }

        // 2. Genre
        if (array_key_exists('genre', $data)) {
            $hasTaxonomyChanges = true;
            $genreIds = [];
            if (! empty($data['genre'])) {
                $genreTax = RadioTaxonomy::firstOrCreate([
                    'type' => 'genre',
                    'slug' => Str::slug($data['genre']),
                ], [
                    'name' => $data['genre'],
                ]);
                $genreIds[] = $genreTax->id;
            }
        } else {
            $genreIds = $existingGrouped->get('genre')?->pluck('id')->all() ?? [];
        }

        // 3. Country
        if (array_key_exists('country', $data)) {
            $hasTaxonomyChanges = true;
            $countryIds = [];
            if (! empty($data['country'])) {
                $countryTax = RadioTaxonomy::firstOrCreate([
                    'type' => 'country',
                    'slug' => Str::slug($data['country']),
                ], [
                    'name' => $data['country'],
                ]);
                $countryIds[] = $countryTax->id;
            }
        } else {
            $countryIds = $existingGrouped->get('country')?->pluck('id')->all() ?? [];
        }

        // 4. Language
        if (array_key_exists('language', $data)) {
            $hasTaxonomyChanges = true;
            $langIds = [];
            if (! empty($data['language'])) {
                $langTax = RadioTaxonomy::firstOrCreate([
                    'type' => 'language',
                    'slug' => Str::slug($data['language']),
                ], [
                    'name' => $data['language'],
                ]);
                $langIds[] = $langTax->id;
            }
        } else {
            $langIds = $existingGrouped->get('language')?->pluck('id')->all() ?? [];
        }

        // 5. Tags
        if (array_key_exists('tags', $data)) {
            $hasTaxonomyChanges = true;
            $tagIds = [];
            $tags = is_string($data['tags']) ? json_decode($data['tags'], true) : $data['tags'];
            if (is_array($tags)) {
                foreach ($tags as $tag) {
                    $slug = Str::slug($tag);
                    if (empty($slug)) {
                        continue;
                    }
                    $tagTax = RadioTaxonomy::firstOrCreate([
                        'type' => 'tag',
                        'slug' => $slug,
                    ], [
                        'name' => $tag,
                    ]);
                    $tagIds[] = $tagTax->id;
                }
            }
        } else {
            $tagIds = $existingGrouped->get('tag')?->pluck('id')->all() ?? [];
        }

        if ($hasTaxonomyChanges) {
            $allTaxonomyIds = array_merge($categoryIds, $genreIds, $countryIds, $langIds, $tagIds);
            $station->taxonomies()->sync($allTaxonomyIds);
        }

        // 6. Sync Collections if provided
        if (array_key_exists('collections', $data) && is_array($data['collections'])) {
            $station->collections()->sync($data['collections']);
        }
    }
}
