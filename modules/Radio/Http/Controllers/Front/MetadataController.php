<?php

declare(strict_types=1);

namespace Modules\Radio\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Modules\Radio\Models\RadioLyricsCache;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Services\MetadataService;

class MetadataController extends Controller
{
    /**
     * JSON metadata endpoint for polling.
     */
    public function metadata(string $id): JsonResponse
    {
        if (session()->isStarted()) {
            session()->save();
        }

        $station = RadioStation::public()
            ->with('metadataCache')
            ->where(function ($q) use ($id) {
                if (is_numeric($id)) {
                    $q->where('id', (int) $id);
                }
                $q->orWhere('slug', $id)
                    ->orWhere('custom_slug', $id);
            })
            ->first();

        if (! $station) {
            return response()->json(['error' => 'Station not found'], 404);
        }

        // On-demand sync if stale
        $isStale = ! $station->metadataCache || ! $station->metadataCache->updated_at || $station->metadataCache->updated_at->diffInSeconds(now()) > 15;
        $cache = app(MetadataService::class)->syncIfStale($station);

        $cachePayload = Cache::get("radio:{$station->id}:metadata");

        $lyrics = null;
        if (($station->settings_json['lyrics_enabled'] ?? false) && $cache?->title && $cache->title !== 'Offline') {
            $lyricsCache = RadioLyricsCache::where('artist', $cache->artist)
                ->where('title', $cache->title)
                ->first();
            $lyrics = $lyricsCache?->lyrics;
        }

        $queue = [];
        $history = [];
        if ($station->provider === 'azuracast' && $station->supports_requests && $station->api_base_url && $station->station_identifier) {
            $queueCacheKey = "radio:station:{$id}:queue";
            $queue = Cache::remember($queueCacheKey, 15, function () use ($station) {
                try {
                    $url = sprintf('%s/api/station/%s/queue', rtrim($station->api_base_url, '/'), urlencode($station->station_identifier));
                    $response = Http::timeout(3)->get($url);
                    if ($response->successful()) {
                        return $response->json() ?? [];
                    }
                } catch (\Throwable $e) {
                    // fail-silent
                }

                return [];
            });

            $historyCacheKey = "radio:station:{$id}:history";
            $history = Cache::remember($historyCacheKey, 15, function () use ($station) {
                try {
                    $url = sprintf('%s/api/station/%s/history', rtrim($station->api_base_url, '/'), urlencode($station->station_identifier));
                    $response = Http::timeout(3)->get($url);
                    if ($response->successful()) {
                        return $response->json() ?? [];
                    }
                } catch (\Throwable $e) {
                    // fail-silent
                }

                return [];
            });
        }

        return response()->json([
            'title' => $cache?->title,
            'song' => $cache?->title,
            'artist' => $cache?->artist,
            'artwork_url' => $cache?->artwork_url,
            'listeners' => $cache?->listeners ?? 0,
            'played_at' => $cachePayload['played_at'] ?? $cache?->played_at,
            'duration' => $cachePayload['duration'] ?? $cache?->duration,
            'health' => $station->health_status,
            'is_stale' => $isStale,
            'lyrics' => $lyrics,
            'queue' => $queue,
            'history' => $history,
        ]);
    }
}
