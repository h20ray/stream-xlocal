<?php

namespace Modules\Radio\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Radio\Http\Controllers\Front\StreamProxyController;

class StationResource extends JsonResource
{
    /**
     * Server-side secrets stripped from settings_json unless withSecrets() is called.
     */
    public const SECRET_SETTINGS = ['lyrics_api_key'];

    private bool $includeSecrets = false;

    /**
     * Keep secret settings in the output. Only for the admin station editor,
     * which must round-trip them so a save does not wipe them.
     */
    public function withSecrets(): static
    {
        $this->includeSecrets = true;

        return $this;
    }

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $settings = $this->settings_json ?? [];
        $isPremium = $this->isPremium();

        if (! $this->includeSecrets) {
            $settings = array_diff_key($settings, array_flip(self::SECRET_SETTINGS));
        }

        // Title text-effects are premium-only; hide them for non-premium
        // stations so leftovers from a previous premium period never leak
        // into the UI.
        if (! $isPremium) {
            unset($settings['title_effect'], $settings['title_effect_trigger']);
        }

        return [
            'id' => $this->id,
            'provider' => $this->provider,
            'name' => $this->name,
            'frequency' => $this->frequency,
            'slug' => $this->slug,
            'description' => $this->description,
            'website' => $this->website,
            'country' => $this->country,
            'city' => $this->city,
            'language' => $this->language,
            'genre' => $this->genre,
            'tags' => $this->tags ?? [],
            'category_id' => $this->category_id,
            'category' => new CategoryResource($this->whenLoaded('category')),
            'network_id' => $this->resource->network_id,
            'is_network_parent' => (bool) $this->resource->is_network_parent,
            'network' => $this->resource->relationLoaded('network') && $this->resource->network ? [
                'id' => $this->resource->network->id,
                'name' => $this->resource->network->name,
                'slug' => $this->resource->network->slug,
            ] : null,
            'collections' => CollectionResource::collection($this->whenLoaded('collections')),
            'collection_ids' => $this->whenLoaded('collections', fn () => $this->collections->pluck('id')->toArray(), []),
            'status' => $this->status,
            'visibility' => $this->visibility,

            'stream_url' => $request->is('admin/*')
                ? $this->stream_url
                : StreamProxyController::getCloakedStreamUrl($this->resource),
            // Exposed publicly so the player can connect to the station's own
            // realtime feed (AzuraCast WebSocket/SSE). The now-playing API is
            // public by design and CORS-enabled on AzuraCast installations.
            'api_base_url' => $this->api_base_url,
            'station_identifier' => $this->station_identifier,
            'mount_name' => $this->mount_name,
            'codec' => $this->codec,
            'bitrate' => $this->bitrate,

            'logo_url' => $this->logo_url,
            'banner_url' => $this->banner_url,
            'cover_url' => $this->cover_url,

            'primary_color' => $this->primary_color,
            'secondary_color' => $this->secondary_color,
            'accent_color' => $this->accent_color,
            'custom_slug' => $this->custom_slug,
            'user_id' => $this->user_id,
            'broadcast_since' => $this->broadcast_since?->toDateString(),
            'social_links' => $this->social_links ?? (object) [],

            'supports_metadata' => $this->supports_metadata,
            'supports_history' => $this->supports_history,
            'supports_listeners' => $this->supports_listeners,
            'supports_artwork' => $this->supports_artwork,
            'supports_requests' => $this->supports_requests,

            'is_premium' => $isPremium,
            'premium_starts_at' => $this->relationLoaded('promotions')
                ? $this->promotions->firstWhere('type', 'premium')?->starts_at?->toIso8601String()
                : $this->promotions()->where('type', 'premium')->first()?->starts_at?->toIso8601String(),
            'premium_ends_at' => $this->relationLoaded('promotions')
                ? $this->promotions->firstWhere('type', 'premium')?->ends_at?->toIso8601String()
                : $this->promotions()->where('type', 'premium')->first()?->ends_at?->toIso8601String(),
            'is_verified' => $this->isVerified(),
            'verified_starts_at' => $this->relationLoaded('promotions')
                ? $this->promotions->firstWhere('type', 'verified')?->starts_at?->toIso8601String()
                : $this->promotions()->where('type', 'verified')->first()?->starts_at?->toIso8601String(),
            'verified_ends_at' => $this->relationLoaded('promotions')
                ? $this->promotions->firstWhere('type', 'verified')?->ends_at?->toIso8601String()
                : $this->promotions()->where('type', 'verified')->first()?->ends_at?->toIso8601String(),
            'is_featured' => $this->isFeatured(),

            'health_status' => $this->health_status,
            'last_health_check' => $this->last_health_check?->toIso8601String(),
            'last_metadata_sync' => $this->last_metadata_sync?->toIso8601String(),

            'seo_title' => $this->seo_title,
            'seo_description' => $this->seo_description,
            'settings_json' => $settings,

            'metadata' => [
                'title' => $this->metadataCache?->title ?? 'Offline',
                'artist' => $this->metadataCache?->artist ?? 'Offline',
                'listeners' => $this->metadataCache?->listeners ?? 0,
                'artwork_url' => $this->metadataCache?->artwork_url,
                'history' => $this->metadataCache?->history_json ?? [],
                'updated_at' => $this->metadataCache?->updated_at?->toIso8601String(),
            ],

            'promotions' => PromotionResource::collection($this->whenLoaded('activePromotions')),
            'gallery_images' => ImageResource::collection($this->whenLoaded('galleryImages')),
            'managers' => $this->whenLoaded('managers', fn () => $this->resource->managers->map(fn ($manager) => [
                'id' => $manager->id,
                'name' => $manager->name,
                'email' => $manager->email,
                'pivot' => $manager->getRelationValue('pivot') ? ['role' => $manager->getRelationValue('pivot')->role] : null,
            ])->values()),
            'followers_count' => $this->whenCounted('followers'),
            'route_alias' => $this->whenLoaded('routeAlias', fn () => $this->routeAlias?->alias),

            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
