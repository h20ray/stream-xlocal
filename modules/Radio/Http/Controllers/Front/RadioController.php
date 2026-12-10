<?php

declare(strict_types=1);

namespace Modules\Radio\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Services\SeoService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Radio\Http\Resources\StationResource;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Services\GeoIp\GeoIpService;
use Modules\Radio\Services\GeoIp\ProximityStationResolver;

class RadioController extends Controller
{
    /**
     * Display the radio homepage with a soft-selling randomized discovery feed.
     */
    public function home(
        Request $request,
        GeoIpService $geoIpService,
        ProximityStationResolver $proximityResolver,
    ): Response {
        // 0. Detect Visitor Geolocation
        $geo = $geoIpService->locate(request: $request);
        $detectedLocation = $geo ? [
            'city' => $geo->cityName,
            'region' => $geo->regionName,
            'country' => $geo->countryName ?: $geo->countryCode,
        ] : null;

        // 1. Resolve Smart Nearby Stations with Auto-Fill
        $proximity = $proximityResolver->resolve($geo, ProximityStationResolver::DEFAULT_TARGET_COUNT);

        // Keep nearby stations out of the general feed below, otherwise the
        // auto-filled proximity set (which now reaches across cities/regions)
        // would show the same card twice on one page.
        $excludeIds = $proximity->stations->pluck('id')->all();

        // 2. Fetch Priority Stations (Pro / Verified / Featured)
        $priorityStations = RadioStation::public()
            ->whereHas('activePromotions', function (Builder $query) {
                $query->whereIn('type', ['premium', 'verified', 'featured']);
            })
            ->when(! empty($excludeIds), fn (Builder $query) => $query->whereNotIn('id', $excludeIds))
            ->with(['metadataCache', 'activePromotions', 'category', 'routeAlias'])
            ->withCount('followers')
            ->inRandomOrder()
            ->take(30)
            ->get();

        $priorityIds = $priorityStations->pluck('id')->all();

        // 3. Fetch General Stations
        $generalStations = RadioStation::public()
            ->when(! empty($excludeIds), fn (Builder $query) => $query->whereNotIn('id', $excludeIds))
            ->when(! empty($priorityIds), fn (Builder $query) => $query->whereNotIn('id', $priorityIds))
            ->with(['metadataCache', 'activePromotions', 'category', 'routeAlias'])
            ->withCount('followers')
            ->inRandomOrder()
            ->take(40)
            ->get();

        // 4. Soft-Selling Interleaving: Blends priority stations naturally with general stations
        $blended = $this->blendStationsSoftSelling($priorityStations, $generalStations, 48);

        SeoService::forHome($priorityStations, $generalStations);

        return Inertia::render('front/Home', [
            'stations' => StationResource::collection($blended)->resolve(),
            'featured' => StationResource::collection($priorityStations)->resolve(),
            'latest' => StationResource::collection($generalStations)->resolve(),
            'nearbyStations' => StationResource::collection($proximity->stations)->resolve(),
            'nearbyMeta' => $proximity->toMetadataArray(),
            'detectedLocation' => $detectedLocation,
            'isLoading' => false,
        ]);
    }

    /**
     * Blend priority stations with general stations to create an organic soft-selling discovery feed.
     *
     * @param  Collection<int, RadioStation>  $priority
     * @param  Collection<int, RadioStation>  $general
     * @return Collection<int, RadioStation>
     */
    protected function blendStationsSoftSelling(Collection $priority, Collection $general, int $limit = 48): Collection
    {
        $priorityList = $priority->shuffle()->values();
        $generalList = $general->shuffle()->values();

        /** @var Collection<int, RadioStation> $result */
        $result = collect();
        $pIdx = 0;
        $gIdx = 0;
        $pCount = $priorityList->count();
        $gCount = $generalList->count();

        while ($result->count() < $limit && ($pIdx < $pCount || $gIdx < $gCount)) {
            // Place 1 priority station if available
            if ($pIdx < $pCount && $result->count() < $limit) {
                $result->push($priorityList->get($pIdx++));
            }

            // Interleave with 1-2 general stations
            $generalTake = min(2, $gCount - $gIdx);
            for ($i = 0; $i < $generalTake && $result->count() < $limit; $i++) {
                $result->push($generalList->get($gIdx++));
            }

            // If no general stations remain, continue filling with remaining priority stations
            if ($gIdx >= $gCount && $pIdx < $pCount && $result->count() < $limit) {
                $result->push($priorityList->get($pIdx++));
            }
        }

        return $result;
    }

    /**
     * Display the radio discover/browse page.
     */
    public function discover(Request $request, GeoIpService $geoIpService): Response
    {
        $geo = $geoIpService->locate(request: $request);
        $detectedLocation = $geo ? [
            'city' => $geo->cityName,
            'region' => $geo->regionName,
            'country' => $geo->countryName ?: $geo->countryCode,
        ] : null;

        $query = RadioStation::public()
            ->with(['metadataCache', 'activePromotions', 'category', 'routeAlias'])
            ->withCount('followers');

        if ($request->filled('city')) {
            $city = trim((string) $request->input('city'));
            $escapedCity = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $city);
            $query->where(function (Builder $q) use ($city, $escapedCity) {
                $q->whereRaw('LOWER(city) = ?', [strtolower($city)])
                    ->orWhere('city', 'like', "%{$escapedCity}%");
            });
        }

        if ($request->filled('genre')) {
            $genre = trim((string) $request->input('genre'));
            $escapedGenre = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $genre);
            $query->where(function (Builder $q) use ($genre, $escapedGenre) {
                $q->whereRaw('LOWER(genre) = ?', [strtolower($genre)])
                    ->orWhere('genre', 'like', "%{$escapedGenre}%");
            });
        }

        if ($request->filled('country')) {
            $query->where('country', $request->input('country'));
        }

        if ($request->filled('language')) {
            $query->where('language', $request->input('language'));
        }

        if ($request->filled('q')) {
            $search = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], (string) $request->input('q'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhere('genre', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $hasFilters = $request->filled('city') || $request->filled('genre') || $request->filled('country') || $request->filled('language') || $request->filled('q');

        // Auto-shuffle with a fresh random seed whenever the active filter set
        // changes, so pagination stays stable within a filter combo but the
        // order refreshes when the user switches city/genre. The seed is keyed
        // per filter-set so two tabs with different filters don't fight over it.
        $seedKey = 'discover_seed.'.md5(serialize($request->only(['city', 'genre', 'country', 'language', 'q'])));
        $seed = (int) $request->session()->get($seedKey, 0);
        if ($seed === 0 || (! $hasFilters && $request->integer('page', 1) === 1)) {
            $seed = random_int(1000, 999999);
            $request->session()->put($seedKey, $seed);
        }

        // Count active promotions per station so promoted stations sort first.
        // Uses the `activePromotions` relation, which binds `now()` as a proper
        // parameter instead of hardcoding a table name / NOW().
        $query->withCount('activePromotions');

        $perPage = min(100, max(1, $request->integer('per_page', 24)));

        if ($request->filled('q')) {
            $stations = $query->orderByDesc('id')->paginate($perPage)->withQueryString();
        } else {
            // Prioritize stations with active promotions, then randomized session ordering
            $stations = $query
                ->orderByDesc('active_promotions_count')
                ->inRandomOrder($seed)
                ->paginate($perPage)
                ->withQueryString();
        }

        $cities = RadioStation::public()
            ->whereNotNull('city')
            ->where('city', '!=', '')
            ->selectRaw('city as name, count(*) as count')
            ->groupBy('city')
            ->orderByDesc('count')
            ->get()
            ->toArray();

        $genres = RadioStation::public()
            ->whereNotNull('genre')
            ->where('genre', '!=', '')
            ->selectRaw('genre as name, count(*) as count')
            ->groupBy('genre')
            ->orderByDesc('count')
            ->get()
            ->toArray();

        SeoService::forDiscover(
            city: $request->input('city'),
            genre: $request->input('genre'),
            query: $request->input('q'),
            total: $stations->total(),
        );

        return Inertia::render('front/Discover', [
            'stations' => StationResource::collection($stations),
            'cities' => $cities,
            'genres' => $genres,
            'filters' => (object) $request->only(['city', 'genre', 'country', 'language', 'q']),
            'detectedLocation' => $detectedLocation,
            'isLoading' => false,
        ]);
    }

    /**
     * Display the radio discover page filtered by a specific city (SEO Directory Hub).
     */
    public function city(Request $request, string $city, GeoIpService $geoIpService): Response
    {
        $request->merge(['city' => $city]);

        return $this->discover($request, $geoIpService);
    }

    /**
     * Display the radio discover page filtered by a specific genre (SEO Directory Hub).
     */
    public function genre(Request $request, string $genre, GeoIpService $geoIpService): Response
    {
        $request->merge(['genre' => $genre]);

        return $this->discover($request, $geoIpService);
    }

    /**
     * Search radio stations for live modal search with fuzzy/multi-field matching.
     */
    public function search(Request $request): JsonResponse
    {
        $q = trim((string) $request->input('q', ''));
        $genre = $request->input('genre');
        $limit = min(50, max(1, (int) $request->input('limit', 20)));

        $query = RadioStation::public()
            ->with(['metadataCache', 'activePromotions', 'category', 'routeAlias'])
            ->withCount('followers');

        if (! empty($genre) && $genre !== 'all') {
            $tokens = array_filter(preg_split('/[\s\/&,]+/', $genre) ?: []);
            $query->where(function ($queryBuilder) use ($genre, $tokens) {
                $queryBuilder->where('genre', $genre);
                if (! empty($tokens)) {
                    $queryBuilder->orWhere(function ($subQb) use ($tokens) {
                        foreach ($tokens as $token) {
                            $escapedToken = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $token);
                            $subQb->orWhere('genre', 'like', "%{$escapedToken}%");
                        }
                    });
                }
            });
        }

        if ($q !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q);
            $query->where(function ($queryBuilder) use ($escaped) {
                $queryBuilder->where('name', 'like', "%{$escaped}%")
                    ->orWhere('city', 'like', "%{$escaped}%")
                    ->orWhere('genre', 'like', "%{$escaped}%")
                    ->orWhere('country', 'like', "%{$escaped}%")
                    ->orWhere('description', 'like', "%{$escaped}%");
            });
        }

        $stations = $query->orderByDesc('id')->take($limit)->get();

        $topGenres = RadioStation::public()
            ->toBase()
            ->whereNotNull('genre')
            ->where('genre', '!=', '')
            ->selectRaw('genre as name, count(*) as count')
            ->groupBy('genre')
            ->orderByDesc('count')
            ->take(3)
            ->get()
            ->map(fn ($g) => [
                'id' => (string) $g->name,
                'label' => (string) $g->name,
                'count' => (int) $g->count,
            ]);

        return response()->json([
            'stations' => StationResource::collection($stations)->resolve(),
            'top_genres' => $topGenres,
            'query' => $q,
        ]);
    }

    /**
     * Get prioritized fallback station candidates when a station encounters a playback error.
     */
    public function fallbackCandidates(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'exclude_id' => ['nullable', 'integer'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:15'],
        ]);

        $excludeId = (int) ($validated['exclude_id'] ?? 0);
        $limit = (int) ($validated['limit'] ?? 5);

        // Single query: stations with an active premium/featured/verified
        // promotion sort first, the rest fill in behind them. Ordering by a
        // promotion count (instead of separate random pulls) guarantees a
        // bounded, distinct-id result — a two-pull approach could re-select a
        // priority station as a filler and under-fill the limit. Within a
        // promotion bucket the order is randomized so refreshes vary.
        $stations = RadioStation::public()
            ->with(['metadataCache', 'activePromotions', 'category', 'routeAlias', 'promotions'])
            ->withCount([
                'activePromotions as priority_promotions_count' => function ($query) {
                    $query->whereIn('type', ['premium', 'featured', 'verified']);
                },
                'followers',
            ])
            ->when($excludeId > 0, fn ($query) => $query->where('id', '!=', $excludeId))
            ->orderByDesc('priority_promotions_count')
            ->inRandomOrder()
            ->take($limit)
            ->get();

        return response()->json([
            'stations' => StationResource::collection($stations)->resolve(),
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }
}
