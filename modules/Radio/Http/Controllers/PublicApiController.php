<?php

namespace Modules\Radio\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Str;
use Modules\Radio\Http\Resources\StationResource;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Services\MetadataService;
use Modules\Radio\Services\StationSearchService;

class PublicApiController extends Controller
{
    public function __construct(
        protected StationSearchService $stationSearchService,
    ) {}

    /**
     * Display a list of published, public radio stations with search and filters.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = RadioStation::with(['metadataCache', 'category', 'collections'])
            ->where('status', 'published')
            ->where('visibility', 'public');

        // Tolerant and fuzzy search filter
        if ($request->filled('search')) {
            $this->stationSearchService->applyToQuery(
                $query,
                (string) $request->input('search'),
                includeDescription: true,
            );
        }

        // Filter by category slug
        if ($request->filled('category')) {
            $category = $request->input('category');
            $query->whereHas('taxonomies', function ($q) use ($category) {
                $q->where('type', 'category')->where('slug', $category);
            });
        }

        // Filter by genre
        if ($request->filled('genre')) {
            $genre = $request->input('genre');
            $query->whereHas('taxonomies', function ($q) use ($genre) {
                $q->where('type', 'genre')
                    ->where(function ($sq) use ($genre) {
                        $sq->where('slug', Str::slug($genre))
                            ->orWhere('name', $genre);
                    });
            });
        }

        // Filter by country
        if ($request->filled('country')) {
            $country = $request->input('country');
            $query->whereHas('taxonomies', function ($q) use ($country) {
                $q->where('type', 'country')
                    ->where(function ($sq) use ($country) {
                        $sq->where('slug', Str::slug($country))
                            ->orWhere('name', $country);
                    });
            });
        }

        // Filter by language
        if ($request->filled('language')) {
            $language = $request->input('language');
            $query->whereHas('taxonomies', function ($q) use ($language) {
                $q->where('type', 'language')
                    ->where(function ($sq) use ($language) {
                        $sq->where('slug', Str::slug($language))
                            ->orWhere('name', $language);
                    });
            });
        }

        // Filter by tag
        if ($request->filled('tag')) {
            $tag = $request->input('tag');
            $query->whereHas('taxonomies', function ($q) use ($tag) {
                $q->where('type', 'tag')
                    ->where(function ($sq) use ($tag) {
                        $sq->where('slug', Str::slug($tag))
                            ->orWhere('name', $tag);
                    });
            });
        }

        $stations = $query->paginate(15)->withQueryString();

        return StationResource::collection($stations);
    }

    /**
     * Fetch a single public radio station by ID or slug.
     */
    public function show(string $slug): StationResource
    {
        $query = RadioStation::with(['metadataCache', 'category', 'collections'])
            ->where('status', 'published')
            ->where('visibility', 'public');

        if (is_numeric($slug)) {
            $station = $query->where('id', (int) $slug)->firstOrFail();
        } else {
            $station = $query->where('slug', $slug)->firstOrFail();
        }

        $this->syncStationMetadataIfStale($station);

        return new StationResource($station);
    }

    /**
     * Get live now playing information for a public radio station.
     */
    public function nowPlaying(string $slug): JsonResponse
    {
        $query = RadioStation::with('metadataCache')
            ->where('status', 'published')
            ->where('visibility', 'public');

        if (is_numeric($slug)) {
            $station = $query->where('id', (int) $slug)->firstOrFail();
        } else {
            $station = $query->where('slug', $slug)->firstOrFail();
        }

        $this->syncStationMetadataIfStale($station);

        // Reuse StationResource mapping for metadata block structure
        $resource = new StationResource($station);
        $data = $resource->toArray(request());

        return response()->json([
            'station' => [
                'id' => $station->id,
                'name' => $station->name,
                'slug' => $station->slug,
            ],
            'now_playing' => $data['metadata'],
        ]);
    }

    private function syncStationMetadataIfStale(RadioStation $station): void
    {
        app(MetadataService::class)->syncIfStale($station);
    }
}
