<?php

namespace Modules\Radio\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'provider' => $this->provider,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'website' => $this->website,
            'country' => $this->country,
            'language' => $this->language,
            'genre' => $this->genre,
            'tags' => $this->tags ?? [],
            'category_id' => $this->category_id,
            'category' => new CategoryResource($this->whenLoaded('category')),
            'collections' => CollectionResource::collection($this->whenLoaded('collections')),
            'collection_ids' => $this->whenLoaded('collections', fn () => $this->collections->pluck('id')->toArray(), []),
            'status' => $this->status,
            'visibility' => $this->visibility,

            'stream_url' => $this->stream_url,
            'api_base_url' => $this->api_base_url,
            'station_identifier' => $this->station_identifier,
            'mount_name' => $this->mount_name,
            'codec' => $this->codec,
            'bitrate' => $this->bitrate,

            'logo_url' => $this->logo_url,
            'banner_url' => $this->banner_url,

            'supports_metadata' => $this->supports_metadata,
            'supports_history' => $this->supports_history,
            'supports_listeners' => $this->supports_listeners,
            'supports_artwork' => $this->supports_artwork,
            'supports_requests' => $this->supports_requests,

            'health_status' => $this->health_status,
            'last_health_check' => $this->last_health_check?->toIso8601String(),
            'last_metadata_sync' => $this->last_metadata_sync?->toIso8601String(),

            'seo_title' => $this->seo_title,
            'seo_description' => $this->seo_description,
            'settings_json' => $this->settings_json ?? (object) [],

            'metadata' => [
                'title' => $this->metadataCache?->title ?? 'Offline',
                'artist' => $this->metadataCache?->artist ?? 'Offline',
                'listeners' => $this->metadataCache?->listeners ?? 0,
                'artwork_url' => $this->metadataCache?->artwork_url,
                'history' => $this->metadataCache?->history_json ?? [],
                'updated_at' => $this->metadataCache?->updated_at?->toIso8601String(),
            ],

            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
