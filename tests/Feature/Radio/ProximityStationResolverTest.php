<?php

declare(strict_types=1);

namespace Tests\Feature\Radio;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Radio\DTO\GeoLocationResult;
use Modules\Radio\Models\RadioCollection;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Services\GeoIp\ProximityStationResolver;
use Tests\TestCase;

class ProximityStationResolverTest extends TestCase
{
    use RefreshDatabase;

    protected ProximityStationResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resolver = app(ProximityStationResolver::class);
    }

    public function test_exact_city_matching_returns_city_tier_when_target_count_is_met(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            RadioStation::create([
                'provider' => 'manual',
                'name' => "Semarang Radio {$i}",
                'slug' => "semarang-radio-{$i}",
                'city' => 'Semarang',
                'country' => 'Indonesia',
                'status' => 'published',
                'visibility' => 'public',
                'stream_url' => "https://example.com/stream{$i}.mp3",
            ]);
        }

        $geo = new GeoLocationResult(
            ip: '114.122.14.88',
            countryCode: 'ID',
            countryName: 'Indonesia',
            regionName: 'Jawa Tengah',
            cityName: 'Semarang',
            latitude: -6.9932,
            longitude: 110.4203,
        );

        $result = $this->resolver->resolve($geo, 12);

        $this->assertEquals('city', $result->tier);
        $this->assertEquals('Semarang', $result->primaryCity);
        $this->assertCount(12, $result->stations);
        $this->assertEquals(['Semarang'], $result->includedCities);
    }

    public function test_auto_fills_remaining_slots_from_radius_when_city_has_few_stations(): void
    {
        // 1. Target city: Jepara with only 2 stations
        $jepara1 = RadioStation::create([
            'provider' => 'manual',
            'name' => 'R-Radio Jepara',
            'slug' => 'r-radio-jepara',
            'city' => 'Jepara',
            'country' => 'Indonesia',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://example.com/jepara1.mp3',
            'settings_json' => ['latitude' => -6.5917, 'longitude' => 110.6728],
        ]);

        $jepara2 = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Pop FM Jepara',
            'slug' => 'pop-fm-jepara',
            'city' => 'Jepara',
            'country' => 'Indonesia',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://example.com/jepara2.mp3',
            'settings_json' => ['latitude' => -6.5920, 'longitude' => 110.6730],
        ]);

        // 2. Neighboring city: Kudus (~25 km away)
        $kudus1 = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Suara Kudus FM',
            'slug' => 'suara-kudus-fm',
            'city' => 'Kudus',
            'country' => 'Indonesia',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://example.com/kudus1.mp3',
            'settings_json' => ['latitude' => -6.8048, 'longitude' => 110.8405],
        ]);

        // 3. Neighboring city: Semarang (~70 km away)
        $semarang1 = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Gajahmada FM Semarang',
            'slug' => 'gajahmada-fm-semarang',
            'city' => 'Semarang',
            'country' => 'Indonesia',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://example.com/semarang1.mp3',
            'settings_json' => ['latitude' => -6.9932, 'longitude' => 110.4203],
        ]);

        $geo = new GeoLocationResult(
            ip: '114.122.14.88',
            countryCode: 'ID',
            countryName: 'Indonesia',
            regionName: 'Jawa Tengah',
            cityName: 'Jepara',
            latitude: -6.5917,
            longitude: 110.6728,
        );

        $result = $this->resolver->resolve($geo, 4);

        $this->assertEquals('city_extended', $result->tier);
        $this->assertEquals('Jepara', $result->primaryCity);
        $this->assertCount(4, $result->stations);

        $stationIds = $result->stations->pluck('id')->all();
        $this->assertContains($jepara1->id, $stationIds);
        $this->assertContains($jepara2->id, $stationIds);
        $this->assertContains($kudus1->id, $stationIds);
        $this->assertContains($semarang1->id, $stationIds);
    }

    public function test_radius_proximity_resolves_nearby_cities_when_target_city_has_zero_stations(): void
    {
        // Target: Salatiga (0 stations in DB). Coordinates: -7.3305, 110.5084
        // Nearby: Boyolali (~25 km, -7.5361, 110.5947), Solo (~45 km, -7.5755, 110.8243)
        $boyolali = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Merapi FM Boyolali',
            'slug' => 'merapi-fm-boyolali',
            'city' => 'Boyolali',
            'country' => 'Indonesia',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://example.com/boyolali.mp3',
            'settings_json' => ['latitude' => -7.5361, 'longitude' => 110.5947],
        ]);

        $solo = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Solopos FM',
            'slug' => 'solopos-fm',
            'city' => 'Solo',
            'country' => 'Indonesia',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://example.com/solo.mp3',
            'settings_json' => ['latitude' => -7.5755, 'longitude' => 110.8243],
        ]);

        $geo = new GeoLocationResult(
            ip: '114.122.14.88',
            countryCode: 'ID',
            countryName: 'Indonesia',
            regionName: 'Jawa Tengah',
            cityName: 'Salatiga',
            latitude: -7.3305,
            longitude: 110.5084,
        );

        $result = $this->resolver->resolve($geo, 6);

        $this->assertEquals('radius', $result->tier);
        $this->assertEquals('Salatiga', $result->primaryCity);
        $this->assertCount(2, $result->stations);

        $stationIds = $result->stations->pluck('id')->all();
        $this->assertContains($boyolali->id, $stationIds);
        $this->assertContains($solo->id, $stationIds);
    }

    public function test_province_fallback_when_city_and_coordinates_have_no_local_radius_stations(): void
    {
        $collection = RadioCollection::create([
            'name' => 'Jawa Tengah',
            'slug' => 'jawa-tengah',
            'description' => 'Stasiun Radio Jawa Tengah',
        ]);

        $jatengStation = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Prambors Solo',
            'slug' => 'prambors-solo',
            'city' => 'Solo',
            'country' => 'Indonesia',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://example.com/prambors-solo.mp3',
        ]);

        $jatengStation->collections()->attach($collection->id);

        $geo = new GeoLocationResult(
            ip: '114.122.14.88',
            countryCode: 'ID',
            countryName: 'Indonesia',
            regionName: 'Jawa Tengah',
            cityName: 'Blora', // Blora has 0 stations and no coordinates
            latitude: null,
            longitude: null,
        );

        $result = $this->resolver->resolve($geo, 6);

        $this->assertEquals('province', $result->tier);
        $this->assertCount(1, $result->stations);
        $this->assertEquals($jatengStation->id, $result->stations->first()?->id);
    }

    public function test_home_page_inertia_props_contain_nearby_stations_and_meta(): void
    {
        $station = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Semarang Hits Radio',
            'slug' => 'semarang-hits-radio',
            'city' => 'Semarang',
            'country' => 'Indonesia',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://example.com/smg.mp3',
        ]);

        $response = $this->withHeaders([
            'CF-IPCountry' => 'ID',
            'CF-IPCity' => 'Semarang',
            'CF-Region' => 'Jawa Tengah',
        ])->get('/');

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('front/Home')
                ->has('nearbyStations')
                ->has('nearbyMeta')
                ->where('nearbyMeta.primary_city', 'Semarang')
                ->where('nearbyMeta.tier', 'city_extended')
                ->where('nearbyMeta.browse_city', 'Semarang')
                ->where('nearbyStations.0.id', $station->id)
            );
    }

    public function test_radius_tier_never_includes_stations_beyond_max_radius(): void
    {
        // Jepara: 1 station inside the 120km radius, 1 station ~1100km away in
        // Jakarta — far outside the bounding box. Regression guard for the
        // SQL-side bbox pre-filter.
        RadioStation::create([
            'provider' => 'manual',
            'name' => 'R-Radio Jepara',
            'slug' => 'r-radio-jepara-nearby',
            'city' => 'Jepara',
            'country' => 'Indonesia',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://example.com/jepara-near.mp3',
            'settings_json' => ['latitude' => -6.5917, 'longitude' => 110.6728],
        ]);

        RadioStation::create([
            'provider' => 'manual',
            'name' => 'Prambors Jakarta',
            'slug' => 'prambors-jakarta-far',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://example.com/jkt-far.mp3',
            'settings_json' => ['latitude' => -6.2000, 'longitude' => 106.8166],
        ]);

        $geo = new GeoLocationResult(
            ip: '114.122.14.88',
            countryCode: 'ID',
            countryName: 'Indonesia',
            regionName: 'Jawa Tengah',
            cityName: 'Jepara',
            latitude: -6.5917,
            longitude: 110.6728,
        );

        $result = $this->resolver->resolve($geo, 4);

        $this->assertEquals('city_extended', $result->tier);
        $this->assertCount(1, $result->stations);
        $this->assertEquals('R-Radio Jepara', $result->stations->first()?->name);
    }

    public function test_province_tier_browse_city_points_at_a_station_city(): void
    {
        $collection = RadioCollection::create([
            'name' => 'Jawa Tengah',
            'slug' => 'jawa-tengah',
            'description' => 'Stasiun Radio Jawa Tengah',
        ]);

        $soloStation = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Prambors Solo',
            'slug' => 'prambors-solo-browse',
            'city' => 'Solo',
            'country' => 'Indonesia',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://example.com/prambors-solo-browse.mp3',
        ]);

        $soloStation->collections()->attach($collection->id);

        $geo = new GeoLocationResult(
            ip: '114.122.14.88',
            countryCode: 'ID',
            countryName: 'Indonesia',
            regionName: 'Jawa Tengah',
            cityName: 'Blora',
            latitude: null,
            longitude: null,
        );

        $result = $this->resolver->resolve($geo, 6);

        $this->assertEquals('province', $result->tier);
        // browse_city must resolve to a city that actually has a returned
        // station (Solo), not the empty primary city (Blora).
        $this->assertEquals('Solo', $result->browseCity());
        $this->assertEquals('Solo', $result->toMetadataArray()['browse_city']);
    }

    public function test_home_grid_excludes_nearby_stations_to_avoid_duplicates(): void
    {
        $nearby = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Semarang Local FM',
            'slug' => 'semarang-local-fm-dedupe',
            'city' => 'Semarang',
            'country' => 'Indonesia',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://example.com/smg-dedupe.mp3',
        ]);

        // A far-away station with no geo data, so it never lands in the
        // nearby set and stays eligible for the main grid.
        RadioStation::create([
            'provider' => 'manual',
            'name' => 'Papua Remote FM',
            'slug' => 'papua-remote-fm-dedupe',
            'city' => 'Jayapura',
            'country' => 'Indonesia',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://example.com/papua-dedupe.mp3',
        ]);

        $response = $this->withHeaders([
            'CF-IPCountry' => 'ID',
            'CF-IPCity' => 'Semarang',
            'CF-Region' => 'Jawa Tengah',
        ])->get('/');

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('front/Home')
                ->has('nearbyStations')
                ->where('nearbyStations.0.id', $nearby->id)
            );

        // `stations` (the blended main feed) must not contain the nearby id.
        $prop = $response->viewData('page')['props']['stations'] ?? [];
        $ids = array_column($prop, 'id');
        $this->assertNotContains($nearby->id, $ids);
    }
}
