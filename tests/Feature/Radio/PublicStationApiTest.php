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

    public function test_public_api_never_exposes_the_lyrics_api_key(): void
    {
        RadioStation::create([
            'provider' => 'manual',
            'name' => 'Lyrics Key Station',
            'slug' => 'lyrics-key-station',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
            'settings_json' => ['lyrics_api_key' => 'secret-key-123', 'lyrics_enabled' => true],
        ]);

        foreach (['api.radio.stations.show', 'api.radio.stations.nowplaying'] as $route) {
            $response = $this->getJson(route($route, ['slug' => 'lyrics-key-station']));

            $response->assertOk();
            $this->assertStringNotContainsString('secret-key-123', (string) $response->getContent());
        }

        $this->assertStringNotContainsString('secret-key-123', (string) $this->getJson(route('api.radio.stations.index'))->getContent());
    }

    public function test_public_search_endpoint_filters_by_genre_and_returns_top_genres(): void
    {
        RadioStation::create([
            'provider' => 'manual',
            'name' => 'Pop Hits Radio',
            'slug' => 'pop-hits-radio',
            'status' => 'published',
            'visibility' => 'public',
            'genre' => 'Pop & Hits',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'stream_url' => 'https://example.com/pop.mp3',
        ]);

        RadioStation::create([
            'provider' => 'manual',
            'name' => 'Dangdut Pantura',
            'slug' => 'dangdut-pantura',
            'status' => 'published',
            'visibility' => 'public',
            'genre' => 'Dangdut & Tradisional',
            'city' => 'Semarang',
            'country' => 'Indonesia',
            'stream_url' => 'https://example.com/dangdut.mp3',
        ]);

        $res = $this->getJson(route('radio.search', ['genre' => 'Dangdut']));
        $res->assertOk();
        $res->assertJsonStructure([
            'stations',
            'top_genres',
            'query',
        ]);
        $res->assertJsonFragment(['name' => 'Dangdut Pantura']);
        $res->assertJsonMissing(['name' => 'Pop Hits Radio']);

        $resPop = $this->getJson(route('radio.search', ['genre' => 'Pop']));
        $resPop->assertOk();
        $resPop->assertJsonFragment(['name' => 'Pop Hits Radio']);
        $resPop->assertJsonMissing(['name' => 'Dangdut Pantura']);
    }
}
