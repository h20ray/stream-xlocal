<?php

declare(strict_types=1);

namespace Modules\Radio\Services\GeoIp;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Modules\Radio\DTO\GeoLocationResult;
use Modules\Radio\DTO\ProximityDiscoveryResult;
use Modules\Radio\Models\RadioStation;

class ProximityStationResolver
{
    /**
     * Default target count to cleanly fill responsive grid rows (divisible by 2, 3, 4, 6, 8).
     */
    public const DEFAULT_TARGET_COUNT = 24;

    /**
     * Maximum proximity search radius in kilometers.
     */
    public const MAX_RADIUS_KM = 120.0;

    /**
     * Resolve and auto-fill nearby stations using a 3-tier fallback.
     */
    public function resolve(?GeoLocationResult $geo, int $targetCount = self::DEFAULT_TARGET_COUNT): ProximityDiscoveryResult
    {
        if ($geo === null) {
            return new ProximityDiscoveryResult(
                stations: collect(),
                tier: 'none'
            );
        }

        $primaryCity = ! empty($geo->cityName) ? trim((string) $geo->cityName) : null;
        $regionName = ! empty($geo->regionName) ? trim((string) $geo->regionName) : null;

        if ($primaryCity === null && $geo->latitude === null) {
            return new ProximityDiscoveryResult(
                stations: collect(),
                tier: 'none'
            );
        }

        /** @var Collection<int, RadioStation> $collectedStations */
        $collectedStations = collect();
        $collectedIds = [];
        $includedCities = [];
        $tier = 'none';

        // -------------------------------------------------------------
        // Tier 1: Exact City Matching
        // -------------------------------------------------------------
        if ($primaryCity !== null) {
            $escapedCity = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $primaryCity);

            $cityStations = RadioStation::public()
                ->where(function (Builder $q) use ($primaryCity, $escapedCity) {
                    $q->where('city', $primaryCity)
                        ->orWhere('city', 'like', "%{$escapedCity}%");
                })
                ->with(['metadataCache', 'activePromotions', 'category', 'routeAlias'])
                ->withCount('followers')
                ->inRandomOrder()
                ->take($targetCount)
                ->get();

            if ($cityStations->isNotEmpty()) {
                $collectedStations = $cityStations;
                $collectedIds = $cityStations->pluck('id')->all();
                $includedCities[] = $primaryCity;
                $tier = $cityStations->count() >= $targetCount ? 'city' : 'city_extended';
            }
        }

        // If exact city already satisfied the full target count, return immediately
        if ($collectedStations->count() >= $targetCount) {
            return new ProximityDiscoveryResult(
                stations: $collectedStations->take($targetCount),
                primaryCity: $primaryCity,
                regionName: $regionName,
                tier: 'city',
                includedCities: array_values(array_unique($includedCities))
            );
        }

        // -------------------------------------------------------------
        // Tier 2: Proximity Radius Auto-Fill (Haversine Distance)
        // -------------------------------------------------------------
        if ($geo->latitude !== null && $geo->longitude !== null && $collectedStations->count() < $targetCount) {
            $remainingSlots = $targetCount - $collectedStations->count();
            $radiusCandidates = $this->fetchRadiusCandidates($geo->latitude, $geo->longitude, $collectedIds, $remainingSlots);

            if ($radiusCandidates->isNotEmpty()) {
                foreach ($radiusCandidates as $candidate) {
                    $collectedStations->push($candidate);
                    $collectedIds[] = $candidate->id;
                    if (! empty($candidate->city)) {
                        $includedCities[] = (string) $candidate->city;
                    }
                }

                if ($tier === 'none') {
                    $tier = 'radius';
                }
            }
        }

        // If target count is satisfied now, return
        if ($collectedStations->count() >= $targetCount) {
            return new ProximityDiscoveryResult(
                stations: $collectedStations->take($targetCount),
                primaryCity: $primaryCity,
                regionName: $regionName,
                tier: $tier,
                includedCities: array_values(array_unique($includedCities))
            );
        }

        // -------------------------------------------------------------
        // Tier 3: Province / Regional Fallback Auto-Fill
        // -------------------------------------------------------------
        if ($regionName !== null && $collectedStations->count() < $targetCount) {
            $remainingSlots = $targetCount - $collectedStations->count();
            $regionSlug = Str::slug($regionName);

            // Escape LIKE wildcards so region names containing `%` or `_` (e.g.
            // from a CF header) match literally instead of acting as wildcards —
            // mirroring the exact-city escape in Tier 1.
            $escapedRegionName = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $regionName);

            $provinceStations = RadioStation::public()
                ->whereNotIn('id', $collectedIds)
                ->where(function (Builder $q) use ($regionSlug, $escapedRegionName) {
                    $q->whereHas('collections', function (Builder $col) use ($regionSlug) {
                        $col->where('slug', $regionSlug)->orWhere('slug', 'like', "%{$regionSlug}%");
                    })
                        ->orWhereHas('taxonomies', function (Builder $tax) use ($regionSlug) {
                            $tax->where('slug', $regionSlug)->orWhere('slug', 'like', "%{$regionSlug}%");
                        })
                        ->orWhere('tags', 'like', "%{$regionSlug}%")
                        ->orWhere('description', 'like', "%{$escapedRegionName}%");
                })
                ->with(['metadataCache', 'activePromotions', 'category', 'routeAlias'])
                ->withCount('followers')
                ->inRandomOrder()
                ->take($remainingSlots)
                ->get();

            if ($provinceStations->isNotEmpty()) {
                foreach ($provinceStations as $station) {
                    $collectedStations->push($station);
                    $collectedIds[] = $station->id;
                    if (! empty($station->city)) {
                        $includedCities[] = (string) $station->city;
                    }
                }

                if ($tier === 'none') {
                    $tier = 'province';
                }
            }
        }

        if ($collectedStations->isEmpty()) {
            return new ProximityDiscoveryResult(
                stations: collect(),
                primaryCity: $primaryCity,
                regionName: $regionName,
                tier: 'none'
            );
        }

        return new ProximityDiscoveryResult(
            stations: $collectedStations,
            primaryCity: $primaryCity,
            regionName: $regionName,
            tier: $tier,
            includedCities: array_values(array_unique(array_filter($includedCities)))
        );
    }

    /**
     * Fetch and sort candidate stations by Haversine distance.
     *
     * The candidate set is pre-filtered in SQL to a conservative bounding box
     * around the user (a square that fully contains the MAX_RADIUS_KM circle),
     * so rows that can never qualify never leave the database. A Great-Circle
     * re-check still runs in PHP because the box is a superset of the circle.
     *
     * @param  array<int, int>  $excludeIds
     * @return Collection<int, RadioStation>
     */
    protected function fetchRadiusCandidates(float $userLat, float $userLng, array $excludeIds, int $limit): Collection
    {
        // Approximate km-per-degree at the user's latitude, then expand the box
        // slightly (1.05x) so a point on the circle edge is never cut off by
        // the flat-earth approximation. Clamp the longitude factor so polar
        // latitudes (cos -> 0) still produce a valid, safe superset box.
        $kmPerDegLat = 111.0;
        $kmPerDegLng = max(111.0 * cos(deg2rad($userLat)), 1.0);
        $latHalf = (self::MAX_RADIUS_KM / $kmPerDegLat) * 1.05;
        $lngHalf = (self::MAX_RADIUS_KM / $kmPerDegLng) * 1.05;

        $allCandidates = RadioStation::public()
            ->when(! empty($excludeIds), fn (Builder $q) => $q->whereNotIn('id', $excludeIds))
            ->whereNotNull('settings_json')
            // CAST the bounds to REAL/DOUBLE: SQLite stores JSON_EXTRACT values
            // as REAL and its type-ordering compares them below any TEXT bound,
            // so a text-bound param would always exclude every row.
            ->whereRaw('JSON_EXTRACT(settings_json, \'$.latitude\') BETWEEN CAST(? AS REAL) AND CAST(? AS REAL)', [$userLat - $latHalf, $userLat + $latHalf])
            ->whereRaw('JSON_EXTRACT(settings_json, \'$.longitude\') BETWEEN CAST(? AS REAL) AND CAST(? AS REAL)', [$userLng - $lngHalf, $userLng + $lngHalf])
            ->with(['metadataCache', 'activePromotions', 'category', 'routeAlias'])
            ->withCount('followers')
            ->get();

        $withDistance = collect();

        foreach ($allCandidates as $station) {
            $settings = $station->settings_json;
            if (! is_array($settings)) {
                continue;
            }

            $stLat = $settings['latitude'] ?? null;
            $stLng = $settings['longitude'] ?? null;

            if ($stLat === null || $stLng === null || ! is_numeric($stLat) || ! is_numeric($stLng)) {
                continue;
            }

            $distKm = $this->calculateHaversineDistance($userLat, $userLng, (float) $stLat, (float) $stLng);

            if ($distKm <= self::MAX_RADIUS_KM) {
                $withDistance->push([
                    'station' => $station,
                    'distance' => $distKm,
                ]);
            }
        }

        return $withDistance
            ->sortBy('distance')
            ->pluck('station')
            ->take($limit)
            ->values();
    }

    /**
     * Calculate Great Circle distance between two points in kilometers.
     */
    public function calculateHaversineDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadiusKm = 6371.0;

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadiusKm * $c;
    }
}
