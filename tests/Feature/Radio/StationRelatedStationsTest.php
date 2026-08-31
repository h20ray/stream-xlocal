<?php

namespace Tests\Feature\Radio;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Radio\Models\RadioStation;
use Tests\TestCase;

class StationRelatedStationsTest extends TestCase
{
    use RefreshDatabase;

    protected RadioStation $station;

    protected function setUp(): void
    {
        parent::setUp();

        $this->station = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Prambors FM',
            'slug' => 'prambors',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://live.pramborsfm.com/stream',
            'country' => 'Indonesia',
            'city' => 'Jakarta',
            'genre' => 'Pop',
        ]);
    }

    protected function makeStation(array $overrides = []): RadioStation
    {
        return RadioStation::create(array_merge([
            'provider' => 'manual',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://example.test/stream.mp3',
        ], $overrides));
    }

    public function test_related_stations_prioritize_same_name_then_city_then_genre(): void
    {
        // Same name + city + genre (highest priority: name match)
        $sameName = $this->makeStation([
            'name' => 'Prambors FM',
            'slug' => 'prambors-2',
            'city' => 'Jakarta',
            'genre' => 'Pop',
        ]);

        // Same city + genre, different name
        $sameCity = $this->makeStation([
            'name' => 'Prambors Extra',
            'slug' => 'prambors-extra',
            'city' => 'Jakarta',
            'genre' => 'Pop',
        ]);

        // Same genre only
        $sameGenre = $this->makeStation([
            'name' => 'Another Station',
            'slug' => 'another',
            'city' => 'Bandung',
            'genre' => 'Pop',
        ]);

        $response = $this->get('/radio/indonesia/prambors');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('front/StationDetail')
            ->has('related', 3)
            ->where('related.0.name', 'Prambors FM')
            ->where('related.1.name', 'Prambors Extra')
            ->where('related.2.name', 'Another Station')
        );
    }

    public function test_related_stations_same_name_ranks_above_same_genre_only(): void
    {
        // A same-name station in a different city should rank above a
        // different-name station that shares the genre.
        $sameNameDifferentCity = $this->makeStation([
            'name' => 'Prambors FM',
            'slug' => 'prambors-bandung',
            'city' => 'Bandung',
            'genre' => 'Pop',
        ]);

        $sameGenreDifferentName = $this->makeStation([
            'name' => 'Other Pop FM',
            'slug' => 'other-pop',
            'city' => 'Surabaya',
            'genre' => 'Pop',
        ]);

        $response = $this->get('/radio/indonesia/prambors');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('front/StationDetail')
            ->has('related', 2)
            ->where('related.0.name', 'Prambors FM')
            ->where('related.1.name', 'Other Pop FM')
        );
    }

    public function test_related_stations_include_city_and_genre_in_payload(): void
    {
        $this->makeStation([
            'name' => 'Prambors Extra',
            'slug' => 'prambors-extra',
            'city' => 'Jakarta',
            'genre' => 'Pop',
        ]);

        $response = $this->get('/radio/indonesia/prambors');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('front/StationDetail')
            ->has('related', 1)
            ->where('related.0.city', 'Jakarta')
            ->where('related.0.genre', 'Pop')
        );
    }

    public function test_related_stations_exclude_the_current_station(): void
    {
        $response = $this->get('/radio/indonesia/prambors');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('front/StationDetail')
            ->has('related', 0)
        );
    }
}
