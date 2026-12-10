<?php

declare(strict_types=1);

namespace Modules\Radio\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Services\ProviderManager;

class SongRequestController extends Controller
{
    /**
     * Get list of requestable songs from AzuraCast for public users.
     */
    public function requestableSongs(Request $request, int $id): JsonResponse
    {
        $station = RadioStation::public()->findOrFail($id);
        if (! $station->supports_requests || ! $station->api_base_url || ! $station->station_identifier) {
            return response()->json([
                'success' => false,
                'items' => [],
                'page' => 1,
                'limit' => 10,
                'total' => 0,
                'has_more' => false,
            ]);
        }

        $validated = $request->validate([
            'q' => 'nullable|string|max:100',
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:50',
            'order_id' => 'nullable|string|max:64',
        ]);

        $q = $validated['q'] ?? null;
        $page = (int) ($validated['page'] ?? 1);
        $limit = (int) ($validated['limit'] ?? 10);
        $orderId = $validated['order_id'] ?? null;

        // 1. Cache the raw AzuraCast requestable songs list for 5 minutes
        $cacheKey = "radio:station:{$id}:requestable_songs";
        $songs = Cache::remember($cacheKey, 300, function () use ($station) {
            $provider = app(ProviderManager::class)->driver($station->provider);

            return $provider->fetchRequestableSongs($station->api_base_url, $station->station_identifier);
        });

        if (empty($songs)) {
            return response()->json([
                'success' => true,
                'items' => [],
                'page' => $page,
                'limit' => $limit,
                'total' => 0,
                'has_more' => false,
            ]);
        }

        $q = $q !== null ? trim($q) : '';
        $random = false;
        if ($q === '' || mb_strlen($q) < 2) {
            $random = true;
        }

        // 2. Perform searching/filtering or shuffling
        $filtered = $songs;
        if (! $random) {
            $qLower = mb_strtolower($q);
            $filtered = array_values(array_filter($songs, function ($item) use ($qLower) {
                $title = mb_strtolower((string) ($item['title'] ?? ''));
                $artist = mb_strtolower((string) ($item['artist'] ?? ''));

                return ($title !== '' && str_contains($title, $qLower))
                    || ($artist !== '' && str_contains($artist, $qLower));
            }));
            $orderId = null; // No random shuffle when searching
        } else {
            // 3. Deterministic seeded shuffling keyed by order_id — avoids caching
            // a full copy of the station's song catalog per request/order_id.
            if (empty($orderId)) {
                $orderId = Str::random(16);
            }

            $keyed = [];
            foreach ($filtered as $idx => $item) {
                $itemKey = (string) ($item['request_id'] ?? $idx);
                $keyed[] = [
                    'hash' => hash('xxh64', $orderId.':'.$itemKey),
                    'item' => $item,
                ];
            }
            usort($keyed, static fn (array $a, array $b): int => strcmp($a['hash'], $b['hash']));
            $filtered = array_column($keyed, 'item');
        }

        // 4. Paginate using array_slice
        $total = count($filtered);
        $offset = ($page - 1) * $limit;
        $slice = $offset < $total ? array_slice($filtered, $offset, $limit) : [];
        $hasMore = ($offset + $limit) < $total;

        return response()->json([
            'success' => true,
            'items' => $slice,
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'has_more' => $hasMore,
            'order_id' => $orderId,
        ]);
    }

    /**
     * Submit a song request for public users.
     */
    public function submitRequest(Request $request, int $id): JsonResponse
    {
        $station = RadioStation::public()->findOrFail($id);
        $requestId = $request->input('request_id');

        if (! $station->supports_requests || ! $station->api_base_url || ! $station->station_identifier || ! $requestId) {
            return response()->json(['success' => false, 'error' => 'Requests are disabled or parameters are invalid.'], 400);
        }

        $provider = app(ProviderManager::class)->driver($station->provider);

        // Fetch requestable songs from cache or API to find track title & artist
        $tracksCacheKey = "radio:station:{$id}:requestable_songs";
        $tracks = Cache::get($tracksCacheKey);
        if (! $tracks) {
            try {
                $tracks = $provider->fetchRequestableSongs($station->api_base_url, $station->station_identifier) ?? [];
                Cache::put($tracksCacheKey, $tracks, 300);
            } catch (\Throwable $e) {
                $tracks = [];
            }
        }

        $requestedTrack = null;
        foreach ($tracks as $track) {
            if (isset($track['request_id']) && (string) $track['request_id'] === (string) $requestId) {
                $requestedTrack = $track;
                break;
            }
        }

        if ($requestedTrack) {
            $reqTitle = strtolower(trim($requestedTrack['title'] ?? ''));
            $reqArtist = strtolower(trim($requestedTrack['artist'] ?? ''));

            if (! empty($reqTitle)) {
                // Fetch the current queue
                $queueCacheKey = "radio:station:{$id}:queue";
                $queue = Cache::remember($queueCacheKey, 15, function () use ($station) {
                    try {
                        $url = sprintf('%s/api/station/%s/queue', rtrim($station->api_base_url, '/'), urlencode($station->station_identifier));
                        $response = Http::timeout(3)->get($url);
                        if ($response->successful()) {
                            return $response->json() ?? [];
                        }
                    } catch (\Throwable $e) {
                    }

                    return [];
                });

                // Match against currently queued items
                foreach ($queue as $qItem) {
                    $qTitle = strtolower(trim($qItem['song']['title'] ?? ''));
                    $qArtist = strtolower(trim($qItem['song']['artist'] ?? ''));
                    if ($qTitle === $reqTitle && $qArtist === $reqArtist) {
                        return response()->json([
                            'success' => false,
                            'error' => 'front.station.requests_already_queued',
                        ], 422);
                    }
                }
            }
        }

        if ($station->settings_json['request_location_restriction_enabled'] ?? false) {
            $userLat = $request->input('latitude');
            $userLng = $request->input('longitude');

            if ($userLat === null || $userLng === null) {
                return response()->json([
                    'success' => false,
                    'error' => 'front.station.location_required',
                ], 422);
            }

            $stationLat = $station->settings_json['latitude'] ?? null;
            $stationLng = $station->settings_json['longitude'] ?? null;
            $radiusMeters = $station->settings_json['radius_meters'] ?? null;

            if ($stationLat === null || $stationLng === null || $radiusMeters === null) {
                return response()->json([
                    'success' => false,
                    'error' => 'front.station.outside_radius',
                ], 422);
            }

            $distance = $this->calculateDistance(
                (float) $userLat,
                (float) $userLng,
                (float) $stationLat,
                (float) $stationLng
            );

            if ($distance > (int) $radiusMeters) {
                return response()->json([
                    'success' => false,
                    'error' => 'front.station.outside_radius',
                ], 422);
            }
        }

        $success = $provider->submitSongRequest(
            $station->api_base_url,
            $station->station_identifier,
            $requestId
        );

        return response()->json(['success' => $success]);
    }

    /**
     * Calculate the distance between two coordinates using the Haversine formula.
     */
    private function calculateDistance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371000; // in meters

        $lat1Rad = deg2rad($lat1);
        $lat2Rad = deg2rad($lat2);
        $deltaLat = deg2rad($lat2 - $lat1);
        $deltaLng = deg2rad($lng2 - $lng1);

        $a = sin($deltaLat / 2) * sin($deltaLat / 2)
            + cos($lat1Rad) * cos($lat2Rad) * sin($deltaLng / 2) * sin($deltaLng / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }
}
