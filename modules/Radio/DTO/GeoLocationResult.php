<?php

namespace Modules\Radio\DTO;

class GeoLocationResult
{
    public function __construct(
        public string $ip,
        public ?string $countryCode = null,
        public ?string $countryName = null,
        public ?string $regionCode = null,
        public ?string $regionName = null,
        public ?string $cityName = null,
        public ?string $postalCode = null,
        public ?float $latitude = null,
        public ?float $longitude = null,
        public ?string $timeZone = null,
        public string $source = 'maxmind',
    ) {}

    /**
     * Convert the DTO to an associative array.
     *
     * @return array{
     *     ip: string,
     *     country_code: string|null,
     *     country_name: string|null,
     *     region_code: string|null,
     *     region_name: string|null,
     *     city_name: string|null,
     *     postal_code: string|null,
     *     latitude: float|null,
     *     longitude: float|null,
     *     time_zone: string|null,
     *     source: string
     * }
     */
    public function toArray(): array
    {
        return [
            'ip' => $this->ip,
            'country_code' => $this->countryCode,
            'country_name' => $this->countryName,
            'region_code' => $this->regionCode,
            'region_name' => $this->regionName,
            'city_name' => $this->cityName,
            'postal_code' => $this->postalCode,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'time_zone' => $this->timeZone,
            'source' => $this->source,
        ];
    }
}
