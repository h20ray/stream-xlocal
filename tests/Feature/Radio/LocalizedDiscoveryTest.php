<?php

namespace Tests\Feature\Radio;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Radio\Models\RadioStation;
use Tests\TestCase;

class LocalizedDiscoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_renders_nearby_stations_matching_detected_city(): void
    {
        $bandungStation = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Ardan Radio Bandung',
            'slug' => 'ardan-radio-bandung',
            'city' => 'Bandung',
            'country' => 'Indonesia',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://example.com/ardan.mp3',
        ]);

        $jakartaStation = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Prambors Jakarta',
            'slug' => 'prambors-jakarta',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://example.com/prambors.mp3',
        ]);

        $response = $this->withHeaders([
            'CF-IPCountry' => 'ID',
            'CF-IPCity' => 'Bandung',
            'CF-Region' => 'Jawa Barat',
        ])->get('/');

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('front/Home')
                ->has('nearbyStations', 1)
                ->where('nearbyStations.0.id', $bandungStation->id)
                ->where('detectedLocation.city', 'Bandung')
                ->where('detectedLocation.region', 'Jawa Barat')
                ->has('stations')
            );
    }

    public function test_discover_page_receives_detected_location_props(): void
    {
        $response = $this->withHeaders([
            'CF-IPCountry' => 'ID',
            'CF-IPCity' => 'Bandung',
            'CF-Region' => 'Jawa Barat',
        ])->get('/discover');

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('front/Discover')
                ->where('detectedLocation.city', 'Bandung')
                ->where('detectedLocation.region', 'Jawa Barat')
                ->has('cities')
                ->has('genres')
            );
    }
}
