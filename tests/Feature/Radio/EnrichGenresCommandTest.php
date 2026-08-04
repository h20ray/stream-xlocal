<?php

namespace Tests\Feature\Radio;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Modules\Radio\Models\RadioSongHistory;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Models\RadioTrack;
use Tests\TestCase;

class EnrichGenresCommandTest extends TestCase
{
    use RefreshDatabase;

    protected RadioStation $station;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->station = RadioStation::create([
            'provider' => 'azuracast',
            'name' => 'Hits FM',
            'slug' => 'hits-fm',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
        ]);
    }

    public function test_command_propagates_existing_database_genres(): void
    {
        $track = RadioTrack::create([
            'canonical_title' => 'Monokrom',
            'canonical_artist' => 'Tulus',
            'slug' => 'tulus-monokrom',
            'genre' => 'Pop',
            'play_count' => 1,
        ]);

        $history = RadioSongHistory::create([
            'station_id' => $this->station->id,
            'track_id' => $track->id,
            'title' => 'Monokrom',
            'artist' => 'Tulus',
            'content_type' => 'song',
            'genre' => null,
            'played_at' => now(),
        ]);

        $this->artisan('radio:enrich-genres')
            ->assertExitCode(0);

        $this->assertDatabaseHas('radio_song_history', [
            'id' => $history->id,
            'genre' => 'Pop',
        ]);
    }

    public function test_command_fetches_missing_genre_from_itunes(): void
    {
        Http::fake([
            'https://itunes.apple.com/search*' => Http::response([
                'resultCount' => 1,
                'results' => [
                    [
                        'trackName' => 'Hati-Hati di Jalan',
                        'artistName' => 'Tulus',
                        'primaryGenreName' => 'Indonesian Pop',
                    ],
                ],
            ]),
        ]);

        $history = RadioSongHistory::create([
            'station_id' => $this->station->id,
            'title' => 'Hati-Hati di Jalan',
            'artist' => 'Tulus',
            'content_type' => 'song',
            'genre' => null,
            'played_at' => now(),
        ]);

        $this->artisan('radio:enrich-genres')
            ->assertExitCode(0);

        $this->assertDatabaseHas('radio_song_history', [
            'id' => $history->id,
            'genre' => 'Indonesian Pop',
        ]);
    }

    public function test_command_does_not_overwrite_existing_genres_without_force(): void
    {
        Http::fake([
            'https://itunes.apple.com/search*' => Http::response([
                'resultCount' => 1,
                'results' => [
                    [
                        'trackName' => 'Hati-Hati di Jalan',
                        'artistName' => 'Tulus',
                        'primaryGenreName' => 'Indonesian Pop',
                    ],
                ],
            ]),
        ]);

        $history = RadioSongHistory::create([
            'station_id' => $this->station->id,
            'title' => 'Hati-Hati di Jalan',
            'artist' => 'Tulus',
            'content_type' => 'song',
            'genre' => 'Rock',
            'played_at' => now(),
        ]);

        $this->artisan('radio:enrich-genres')
            ->assertExitCode(0);

        $this->assertDatabaseHas('radio_song_history', [
            'id' => $history->id,
            'genre' => 'Rock',
        ]);
    }

    public function test_force_re_enriches_existing_genres(): void
    {
        Http::fake([
            'https://itunes.apple.com/search*' => Http::response([
                'resultCount' => 1,
                'results' => [
                    [
                        'trackName' => 'Hati-Hati di Jalan',
                        'artistName' => 'Tulus',
                        'primaryGenreName' => 'Indonesian Pop',
                    ],
                ],
            ]),
        ]);

        RadioSongHistory::create([
            'station_id' => $this->station->id,
            'title' => 'Hati-Hati di Jalan',
            'artist' => 'Tulus',
            'content_type' => 'song',
            'genre' => 'Rock',
            'played_at' => now(),
        ]);

        $this->artisan('radio:enrich-genres', ['--force' => true])
            ->assertExitCode(0);

        $this->assertDatabaseHas('radio_song_history', [
            'title' => 'Hati-Hati di Jalan',
            'artist' => 'Tulus',
            'genre' => 'Indonesian Pop',
        ]);
    }

    public function test_blank_genre_history_is_ignored_when_other_track_matches(): void
    {
        Http::fake([
            'https://itunes.apple.com/search*' => Http::response([
                'resultCount' => 0,
                'results' => [],
            ]),
        ]);

        RadioSongHistory::create([
            'station_id' => $this->station->id,
            'title' => 'Monokrom',
            'artist' => 'Tulus',
            'content_type' => 'song',
            'genre' => 'Pop',
            'played_at' => now(),
        ]);

        RadioSongHistory::create([
            'station_id' => $this->station->id,
            'title' => 'Monokrom',
            'artist' => 'Tulus',
            'content_type' => 'song',
            'genre' => '',
            'played_at' => now(),
        ]);

        $this->artisan('radio:enrich-genres')
            ->assertExitCode(0);

        $this->assertDatabaseHas('radio_song_history', [
            'title' => 'Monokrom',
            'artist' => 'Tulus',
            'genre' => 'Pop',
        ]);
    }
}
