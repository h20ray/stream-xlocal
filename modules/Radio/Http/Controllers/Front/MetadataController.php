<?php

declare(strict_types=1);

namespace Modules\Radio\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Modules\Radio\Models\RadioLyricsCache;
use Modules\Radio\Models\RadioStation;

class MetadataController extends Controller
{
    /**
     * JSON metadata endpoint for polling.
     */
    public function metadata(int $id): JsonResponse
    {
        $station = RadioStation::public()
            ->with('metadataCache')
            ->find($id);

        if (! $station) {
            return response()->json(['error' => 'Station not found'], 404);
        }

        $cache = $station->metadataCache;
        $cachePayload = Cache::get("radio:{$id}:metadata");

        // Determine data freshness
        $lastSync = $cache?->updated_at;
        $isStale = $lastSync && $lastSync->diffInMinutes(now()) > 5;

        $lyrics = null;
        if (($station->settings_json['lyrics_enabled'] ?? false) && $cache?->title && $cache->title !== 'Offline') {
            $lyricsCache = RadioLyricsCache::where('artist', $cache->artist)
                ->where('title', $cache->title)
                ->first();
            $lyrics = $lyricsCache?->lyrics;
        }

        return response()->json([
            'song' => $cache?->title,
            'artist' => $cache?->artist,
            'artwork_url' => $cache?->artwork_url,
            'listeners' => $cache?->listeners ?? 0,
            'played_at' => $cachePayload['played_at'] ?? null,
            'duration' => $cachePayload['duration'] ?? null,
            'health' => $station->health_status,
            'is_stale' => $isStale,
            'lyrics' => $lyrics,
        ]);
    }
}
