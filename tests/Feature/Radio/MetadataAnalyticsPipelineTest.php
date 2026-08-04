<?php

namespace Tests\Feature\Radio;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Modules\Radio\DTO\MetadataInfo;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Models\RadioTrack;
use Modules\Radio\Models\RadioTrackVariant;
use Modules\Radio\Services\MetadataService;
use Tests\TestCase;

class MetadataAnalyticsPipelineTest extends TestCase
{
    use RefreshDatabase;

    protected function createStation(string $name = 'Test Hits FM', string $slug = 'test-hits-fm'): RadioStation
    {
        return RadioStation::create([
            'provider' => 'azuracast',
            'name' => $name,
            'slug' => $slug,
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
            'api_base_url' => 'https://demo.azuracast.com',
            'station_identifier' => 'test_station',
        ]);
    }

    public function test_processes_song_and_creates_canonical_track_and_variant(): void
    {
        Http::fake([
            'itunes.apple.com/*' => Http::response([
                'resultCount' => 1,
                'results' => [
                    [
                        'trackName' => 'Die For You (Remix)',
                        'artistName' => 'The Weeknd & Ariana Grande',
                        'trackId' => 1672322301,
                        'artworkUrl100' => 'https://is1-ssl.mzstatic.com/image/thumb/100x100bb.jpg',
                    ],
                ],
            ], 200),
        ]);

        $station = $this->createStation('Test Hits FM', 'test-hits-fm');

        /** @var MetadataService $service */
        $service = app(MetadataService::class);

        $service->processMetadataUpdate($station, new MetadataInfo(
            title: 'DIE FOR YOU (REMIX)',
            artist: 'THE WEEKND',
            listeners: 25
        ));

        $this->assertDatabaseHas('radio_song_history', [
            'station_id' => $station->id,
            'content_type' => 'song',
            'title' => 'Die For You (Remix)',
            'artist' => 'The Weeknd & Ariana Grande',
        ]);

        $this->assertDatabaseHas('radio_tracks', [
            'canonical_title' => 'Die For You',
            'canonical_artist' => 'The Weeknd & Ariana Grande',
            'play_count' => 1,
        ]);

        $this->assertDatabaseHas('radio_track_variants', [
            'variant_title' => 'Die For You (Remix)',
            'version_type' => 'remix',
            'itunes_track_id' => '1672322301',
            'play_count' => 1,
        ]);
    }

    public function test_processes_spot_ad_without_creating_music_track(): void
    {
        $station = $this->createStation('Test Spot FM', 'test-spot-fm');

        /** @var MetadataService $service */
        $service = app(MetadataService::class);

        $service->processMetadataUpdate($station, new MetadataInfo(
            title: 'SPOTBAPENDA DKI VS PEMBEBASAN POKOK 2026',
            artist: 'SPOTBAPENDA DKI VS PEMBEBASAN POKOK 2026',
            listeners: 10
        ));

        $this->assertDatabaseHas('radio_song_history', [
            'station_id' => $station->id,
            'content_type' => 'ad_spot',
            'track_id' => null,
            'track_variant_id' => null,
        ]);

        $this->assertSame(0, RadioTrack::count());
        $this->assertSame(0, RadioTrackVariant::count());
    }

    public function test_processes_sweeper_and_cue_code(): void
    {
        $station = $this->createStation('Prambors FM', 'prambors-fm');

        /** @var MetadataService $service */
        $service = app(MetadataService::class);

        $service->processMetadataUpdate($station, new MetadataInfo(
            title: 'FEMAL - SWEEPER TAGLINE VS MID MALE-FEMALE',
            artist: 'SWEEPER TAGLINE VS MID MALE',
            listeners: 5
        ));

        $this->assertDatabaseHas('radio_song_history', [
            'station_id' => $station->id,
            'content_type' => 'sweeper',
        ]);

        $service->processMetadataUpdate($station, new MetadataInfo(
            title: 'MUDE',
            artist: '001',
            listeners: 5
        ));

        $this->assertDatabaseHas('radio_song_history', [
            'station_id' => $station->id,
            'content_type' => 'cue_code',
        ]);

        $this->assertSame(0, RadioTrack::count());
    }
}
