<?php

namespace Modules\Radio\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Radio\Actions\BuildStationProfileAction;
use Modules\Radio\Contracts\ProviderContract;
use Modules\Radio\Http\Resources\StationResource;
use Modules\Radio\Models\RadioLyricsCache;
use Modules\Radio\Models\RadioStation;

class FrontOfficeController extends Controller
{
    /**
     * Display the radio homepage.
     */
    public function home(): Response
    {
        $featured = RadioStation::public()
            ->promoted('featured')
            ->with(['metadataCache', 'activePromotions', 'category'])
            ->withCount('followers')
            ->orderByDesc('id')
            ->take(12)
            ->get();

        $latest = RadioStation::public()
            ->with(['metadataCache', 'category'])
            ->withCount('followers')
            ->latest()
            ->take(12)
            ->get();

        return Inertia::render('front/Home', [
            'featured' => StationResource::collection($featured)->resolve(),
            'latest' => StationResource::collection($latest)->resolve(),
        ]);
    }

    /**
     * Display the radio discover/browse page.
     */
    public function discover(Request $request): Response
    {
        $query = RadioStation::public()
            ->with(['metadataCache', 'activePromotions', 'category'])
            ->withCount('followers');

        if ($request->filled('genre')) {
            $query->where('genre', $request->input('genre'));
        }

        if ($request->filled('country')) {
            $query->where('country', $request->input('country'));
        }

        if ($request->filled('language')) {
            $query->where('language', $request->input('language'));
        }

        if ($request->filled('q')) {
            $search = $request->input('q');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $stations = $query->orderByDesc('id')->paginate(24);

        return Inertia::render('front/Discover', [
            'stations' => StationResource::collection($stations),
            'filters' => (object) $request->only(['genre', 'country', 'language', 'q']),
        ]);
    }

    /**
     * Display a single station profile page.
     */
    public function show(Request $request, string $country, string $slug): Response
    {
        $station = RadioStation::public()
            ->whereRaw('LOWER(country) = ?', [strtolower($country)])
            ->where('slug', $slug)
            ->with(['metadataCache', 'activePromotions', 'galleryImages', 'taxonomies', 'category', 'followers'])
            ->withCount('followers')
            ->firstOrFail();

        $props = (new BuildStationProfileAction)->handle($station, $request);

        return Inertia::render('front/Stations/Show', $props);
    }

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
        $hasDbCache = $cache && $cache->title && $cache->title !== 'Offline';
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

    /**
     * Toggle follow/unfollow for a station.
     */
    public function toggleFollow(Request $request, int $id): RedirectResponse
    {
        $station = RadioStation::public()->findOrFail($id);
        $user = $request->user();

        $station->followers()->toggle($user->id);

        return back();
    }

    /**
     * Get list of requestable songs from AzuraCast for public users.
     */
    public function requestableSongs(int $id): JsonResponse
    {
        $station = RadioStation::public()->findOrFail($id);
        if (! $station->supports_requests || ! $station->api_base_url || ! $station->station_identifier) {
            return response()->json([]);
        }

        $provider = app(ProviderContract::class);
        $songs = $provider->fetchRequestableSongs($station->api_base_url, $station->station_identifier);

        return response()->json($songs);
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

        $provider = app(ProviderContract::class);
        $success = $provider->submitSongRequest(
            $station->api_base_url,
            $station->station_identifier,
            $requestId
        );

        return response()->json(['success' => $success]);
    }
}
