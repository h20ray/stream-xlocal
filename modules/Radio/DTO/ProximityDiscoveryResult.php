<?php

declare(strict_types=1);

namespace Modules\Radio\DTO;

use Illuminate\Support\Collection;
use Modules\Radio\Models\RadioStation;

class ProximityDiscoveryResult
{
    /**
     * @param  Collection<int, RadioStation>  $stations
     * @param  array<int, string>  $includedCities
     */
    public function __construct(
        public Collection $stations,
        public ?string $primaryCity = null,
        public ?string $regionName = null,
        public string $tier = 'none', // 'city' | 'city_extended' | 'radius' | 'province' | 'none'
        public array $includedCities = [],
    ) {}

    public function isEmpty(): bool
    {
        return $this->stations->isEmpty();
    }

    public function isNotEmpty(): bool
    {
        return ! $this->isEmpty();
    }

    /**
     * The city a "View All" browse link should point at — the one that actually
     * yields results. For exact tiers that is the primary city; for radius /
     * province tiers the primary city has too few (or zero) stations, so fall
     * back to the nearest resolved station's city instead.
     */
    public function browseCity(): ?string
    {
        if (in_array($this->tier, ['city', 'city_extended'], true)) {
            return $this->primaryCity;
        }

        return $this->includedCities[0] ?? $this->primaryCity;
    }

    /**
     * @return array{
     *     tier: string,
     *     primary_city: string|null,
     *     region_name: string|null,
     *     included_cities: array<int, string>,
     *     browse_city: string|null,
     *     count: int
     * }
     */
    public function toMetadataArray(): array
    {
        return [
            'tier' => $this->tier,
            'primary_city' => $this->primaryCity,
            'region_name' => $this->regionName,
            'included_cities' => $this->includedCities,
            'browse_city' => $this->browseCity(),
            'count' => $this->stations->count(),
        ];
    }
}
