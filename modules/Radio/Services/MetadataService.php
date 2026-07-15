<?php

namespace Modules\Radio\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Modules\Radio\Contracts\ProviderContract;
use Modules\Radio\Events\MetadataUpdated;
use Modules\Radio\Models\RadioMetadataCache;
use Modules\Radio\Models\RadioStation;

class MetadataService
{
    public function __construct(
        protected ProviderContract $provider
    ) {}

    /**
     * Fetch and synchronize metadata for a station.
     */
    public function sync(RadioStation $station): RadioMetadataCache
    {
        $metaInfo = $this->provider->fetchMetadata(
            $station->api_base_url ?? $station->stream_url,
            $station->station_identifier ?? ''
        );

        // Update database cache record
        $cache = RadioMetadataCache::updateOrCreate(
            ['station_id' => $station->id],
            [
                'title' => $metaInfo->title,
                'artist' => $metaInfo->artist,
                'listeners' => $metaInfo->listeners,
                'artwork_url' => $metaInfo->artworkUrl,
                'history_json' => $metaInfo->historyJson,
                'updated_at' => Carbon::now(),
            ]
        );

        $station->update([
            'last_metadata_sync' => Carbon::now(),
        ]);

        // Update fast Cache (Redis/Memcached/File) for SSE streaming
        $ttl = config('radio.cache_ttl', 5);
        Cache::put("radio:{$station->id}:metadata", [
            'song' => $metaInfo->title ?? 'Unknown',
            'artist' => $metaInfo->artist ?? 'Unknown',
            'listeners' => $metaInfo->listeners,
            'artwork_url' => $metaInfo->artworkUrl,
            'health' => $station->health_status,
            'updated_at' => Carbon::now()->toIso8601String(),
        ], $ttl);

        // Dispatch updated event
        event(new MetadataUpdated($station, $cache));

        return $cache;
    }
}
