<?php

namespace Tests\Feature\Radio;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Modules\Radio\Contracts\ProviderContract;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Services\ProviderManager;
use Tests\TestCase;

class RadioSongRequestTest extends TestCase
{
    use RefreshDatabase;

    protected RadioStation $station;

    protected function setUp(): void
    {
        parent::setUp();

        $this->station = RadioStation::create([
            'provider' => 'azuracast',
            'name' => 'Tujuhcahaya FM',
            'slug' => 'tujuhcahaya',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://stream.tujuhcahaya.com/radio.mp3',
            'api_base_url' => 'https://stream.tujuhcahaya.com',
            'station_identifier' => 'redsoul_radio',
            'supports_requests' => true,
        ]);
    }

    public function test_can_search_requestable_songs_case_insensitively(): void
    {
        $cacheKey = "radio:station:{$this->station->id}:requestable_songs";
        Cache::put($cacheKey, [
            [
                'request_id' => '1',
                'title' => 'Houdini',
                'artist' => 'Dua Lipa',
                'album' => 'Orchid',
                'art' => null,
            ],
            [
                'request_id' => '2',
                'title' => 'Best Part',
                'artist' => 'Daniel Caesar',
                'album' => 'Freudian',
                'art' => null,
            ],
            [
                'request_id' => '3',
                'title' => 'Supermassive Black Hole',
                'artist' => 'Muse',
                'album' => 'Black Holes and Revelations',
                'art' => null,
            ],
        ], 300);

        // Search for 'Dua Lipa'
        $response = $this->getJson("/radio/{$this->station->id}/requests?q=Dua+Lipa");

        $response->assertStatus(200)
            ->assertJsonPath('total', 1)
            ->assertJsonPath('items.0.title', 'Houdini')
            ->assertJsonPath('items.0.artist', 'Dua Lipa');

        // Search for lowercase 'dua lipa'
        $response = $this->getJson("/radio/{$this->station->id}/requests?q=dua+lipa");

        $response->assertStatus(200)
            ->assertJsonPath('total', 1)
            ->assertJsonPath('items.0.title', 'Houdini');

        // Search for partial 'caesar'
        $response = $this->getJson("/radio/{$this->station->id}/requests?q=caesar");

        $response->assertStatus(200)
            ->assertJsonPath('total', 1)
            ->assertJsonPath('items.0.title', 'Best Part');

        // Search for 'muse'
        $response = $this->getJson("/radio/{$this->station->id}/requests?q=muse");

        $response->assertStatus(200)
            ->assertJsonPath('total', 1)
            ->assertJsonPath('items.0.title', 'Supermassive Black Hole')
            ->assertJsonPath('items.0.artist', 'Muse');
    }

    public function test_cannot_request_song_already_in_queue(): void
    {
        $cacheKey = "radio:station:{$this->station->id}:requestable_songs";
        Cache::put($cacheKey, [
            [
                'request_id' => '123',
                'title' => 'Houdini',
                'artist' => 'Dua Lipa',
                'album' => 'Orchid',
                'art' => null,
            ],
        ], 300);

        // Put 'Houdini' in the cached queue
        $queueCacheKey = "radio:station:{$this->station->id}:queue";
        Cache::put($queueCacheKey, [
            [
                'song' => [
                    'title' => 'Houdini',
                    'artist' => 'Dua Lipa',
                ],
            ],
        ], 15);

        // Submit request for Houdini (request_id = 123)
        $response = $this->postJson("/radio/{$this->station->id}/requests", [
            'request_id' => '123',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error', 'front.station.requests_already_queued');
    }

    public function test_short_search_query_falls_back_to_randomized_shuffling(): void
    {
        $cacheKey = "radio:station:{$this->station->id}:requestable_songs";
        Cache::put($cacheKey, [
            [
                'request_id' => '1',
                'title' => 'Houdini',
                'artist' => 'Dua Lipa',
                'album' => 'Orchid',
                'art' => null,
            ],
            [
                'request_id' => '2',
                'title' => 'Best Part',
                'artist' => 'Daniel Caesar',
                'album' => 'Freudian',
                'art' => null,
            ],
        ], 300);

        // Search for 'd' (length 1)
        $response = $this->getJson("/radio/{$this->station->id}/requests?q=d");

        $response->assertStatus(200)
            ->assertJsonPath('total', 2) // Returns all because it falls back to random list
            ->assertJsonStructure(['items', 'order_id']);

        $this->assertNotEmpty($response->json('order_id'));
    }

    public function test_cannot_request_song_if_restricted_and_coordinates_missing(): void
    {
        $restrictedStation = RadioStation::create([
            'provider' => 'azuracast',
            'name' => 'Restricted Radio',
            'slug' => 'restricted',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://stream.restricted.com/radio.mp3',
            'api_base_url' => 'https://stream.restricted.com',
            'station_identifier' => 'restricted_radio',
            'supports_requests' => true,
            'settings_json' => [
                'request_location_restriction_enabled' => true,
                'latitude' => -8.4095,
                'longitude' => 115.1889,
                'radius_meters' => 500,
            ],
        ]);

        $cacheKey = "radio:station:{$restrictedStation->id}:requestable_songs";
        Cache::put($cacheKey, [
            [
                'request_id' => '999',
                'title' => 'Test Song',
                'artist' => 'Test Artist',
                'album' => 'Test Album',
                'art' => null,
            ],
        ], 300);

        $response = $this->postJson("/radio/{$restrictedStation->id}/requests", [
            'request_id' => '999',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error', 'front.station.location_required');
    }

    public function test_cannot_request_song_if_restricted_and_outside_radius(): void
    {
        $restrictedStation = RadioStation::create([
            'provider' => 'azuracast',
            'name' => 'Restricted Radio',
            'slug' => 'restricted',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://stream.restricted.com/radio.mp3',
            'api_base_url' => 'https://stream.restricted.com',
            'station_identifier' => 'restricted_radio',
            'supports_requests' => true,
            'settings_json' => [
                'request_location_restriction_enabled' => true,
                'latitude' => -8.4095,
                'longitude' => 115.1889,
                'radius_meters' => 500,
            ],
        ]);

        $cacheKey = "radio:station:{$restrictedStation->id}:requestable_songs";
        Cache::put($cacheKey, [
            [
                'request_id' => '999',
                'title' => 'Test Song',
                'artist' => 'Test Artist',
                'album' => 'Test Album',
                'art' => null,
            ],
        ], 300);

        $response = $this->postJson("/radio/{$restrictedStation->id}/requests", [
            'request_id' => '999',
            'latitude' => -8.5,
            'longitude' => 115.3,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error', 'front.station.outside_radius');
    }

    public function test_can_request_song_if_restricted_and_inside_radius(): void
    {
        $restrictedStation = RadioStation::create([
            'provider' => 'azuracast',
            'name' => 'Restricted Radio',
            'slug' => 'restricted',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://stream.restricted.com/radio.mp3',
            'api_base_url' => 'https://stream.restricted.com',
            'station_identifier' => 'restricted_radio',
            'supports_requests' => true,
            'settings_json' => [
                'request_location_restriction_enabled' => true,
                'latitude' => -8.4095,
                'longitude' => 115.1889,
                'radius_meters' => 500,
            ],
        ]);

        $cacheKey = "radio:station:{$restrictedStation->id}:requestable_songs";
        Cache::put($cacheKey, [
            [
                'request_id' => '999',
                'title' => 'Test Song',
                'artist' => 'Test Artist',
                'album' => 'Test Album',
                'art' => null,
            ],
        ], 300);

        $mockProvider = $this->mock(ProviderContract::class);
        $mockProvider->shouldReceive('submitSongRequest')
            ->once()
            ->with('https://stream.restricted.com', 'restricted_radio', '999')
            ->andReturn(true);

        $mockManager = $this->mock(ProviderManager::class);
        $mockManager->shouldReceive('driver')
            ->with('azuracast')
            ->andReturn($mockProvider);

        $response = $this->postJson("/radio/{$restrictedStation->id}/requests", [
            'request_id' => '999',
            'latitude' => -8.4095,
            'longitude' => 115.1889,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true);
    }
}
