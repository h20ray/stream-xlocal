<?php

declare(strict_types=1);

namespace Modules\Radio\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Radio\Http\Resources\StationResource;
use Modules\Radio\Models\RadioStation;

class RadioController extends Controller
{
    /**
     * Display the radio homepage.
     */
    public function home(): Response
    {
        $featured = RadioStation::public()
            ->promoted('featured')
            ->with(['metadataCache', 'activePromotions', 'category', 'routeAlias'])
            ->withCount('followers')
            ->orderByDesc('id')
            ->take(24)
            ->get();

        $latest = RadioStation::public()
            ->with(['metadataCache', 'category', 'routeAlias'])
            ->withCount('followers')
            ->latest()
            ->take(24)
            ->get();

        return Inertia::render('front/Home', [
            'featured' => StationResource::collection($featured)->resolve(),
            'latest' => StationResource::collection($latest)->resolve(),
            'isLoading' => false,
        ]);
    }

    /**
     * Display the radio discover/browse page.
     */
    public function discover(Request $request): Response
    {
        $query = RadioStation::public()
            ->with(['metadataCache', 'activePromotions', 'category', 'routeAlias'])
            ->withCount('followers');

        if ($request->filled('city')) {
            $query->where('city', $request->input('city'));
        }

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

        if ($request->filled('q')) {
            $stations = $query->orderByDesc('id')->paginate($request->integer('per_page', 24))->withQueryString();
        } else {
            // Prioritize stations with active promotions, then randomized session ordering
            $stations = $query
                ->orderByDesc('active_promotions_count')
                ->inRandomOrder($seed)
                ->paginate($request->integer('per_page', 24))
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

        $siteTitle = Setting::get('site_title', config('app.name'));
        View::share('seoTitle', __('Discover Radio Stations').' - '.$siteTitle);

        return Inertia::render('front/Discover', [
            'stations' => StationResource::collection($stations),
            'cities' => $cities,
            'genres' => $genres,
            'filters' => (object) $request->only(['city', 'genre', 'country', 'language', 'q']),
            'isLoading' => false,
        ]);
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
