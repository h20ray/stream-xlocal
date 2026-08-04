<?php

namespace Tests\Feature\Radio;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Radio\Models\RadioStation;
use Tests\TestCase;

class PublicStationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_api_index_lists_published_stations_with_filters(): void
    {
        $station = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Public API Station',
            'slug' => 'public-api-station',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
        ]);

        $privateStation = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Private API Station',
            'slug' => 'private-api-station',
            'status' => 'published',
            'visibility' => 'private',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
        ]);

        $response = $this->getJson(route('api.radio.stations.index'));

        $response->assertOk();
        $response->assertJsonCount(2, 'data');
        $response->assertJsonFragment([
            'slug' => 'public-api-station',
        ]);
        $response->assertJsonMissing(['slug' => 'private-api-station']);

        $responseSearch = $this->getJson(route('api.radio.stations.index', ['search' => 'Public']));
        $responseSearch->assertOk();
        $responseSearch->assertJsonCount(1, 'data');

        $responseSearchEmpty = $this->getJson(route('api.radio.stations.index', ['search' => 'NoneMatching']));
        $responseSearchEmpty->assertOk();
        $responseSearchEmpty->assertJsonCount(0, 'data');
    }

    public function test_public_api_show_returns_station_details(): void
    {
        $station = RadioStation::create([
            'provider' => 'manual',
            'name' => 'API Show Station',
            'slug' => 'api-show-station',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
        ]);

        $response = $this->getJson(route('api.radio.stations.show', ['slug' => 'api-show-station']));

        $response->assertOk();
        $response->assertJsonFragment([
            'name' => 'API Show Station',
            'slug' => 'api-show-station',
        ]);
    }
}
