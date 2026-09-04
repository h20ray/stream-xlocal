<?php

namespace Tests\Feature\Radio;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Modules\Radio\Models\RadioLyricsCache;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Services\Analytics\TrackSanitizer;
use Modules\Radio\Services\Artwork\ArtworkSearchStrategyBuilder;
use Modules\Radio\Services\Artwork\ItunesArtworkResolver;
use Modules\Radio\Services\Artwork\TextNormalizer;
use Modules\Radio\Services\Lyrics\ChartlyricsProvider;
use Modules\Radio\Services\Lyrics\LyricsService;
use Modules\Radio\Services\Lyrics\XLocalProvider;
use Tests\TestCase;

class ArtworkAndLyricsResolversTest extends TestCase
{
    use RefreshDatabase;

    public function test_itunes_artwork_resolver_resolves_high_res_artwork(): void
    {
        Storage::fake('public');
        Http::fake([
            'https://itunes.apple.com/search*' => Http::response([
                'results' => [
                    [
                        'artistName' => 'Michael Jackson',
                        'trackName' => 'Beat It',
                        'artworkUrl100' => 'https://example.com/cover/100x100bb.jpg',
                    ],
                ],
            ], 200),
            'https://example.com/cover/600x600bb.jpg' => Http::response('fake image data', 200, ['Content-Type' => 'image/jpeg']),
        ]);

        $resolver = app(ItunesArtworkResolver::class);
        $artwork = $resolver->resolve('Beat It', 'Michael Jackson');

        $this->assertStringStartsWith('/storage/artwork/', $artwork);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $artwork));
    }

    public function test_artwork_strategy_builder_splits_comma_joined_artist_variants(): void
    {
        $builder = new ArtworkSearchStrategyBuilder(new TextNormalizer);

        $strategy = $builder->build('The Lantis, Kunto Aji', 'Ambang Rindu');

        // The full artist string poisons iTunes AND-matching, so the split
        // primary artist must be present as a standalone search variant.
        $this->assertContains('The Lantis', $strategy['artist_variants']);
        $this->assertContains('Ambang Rindu', $strategy['search_terms']);
    }

    public function test_track_sanitizer_extracts_primary_artist_from_multi_artist_strings(): void
    {
        $sanitizer = app(TrackSanitizer::class);

        $this->assertSame('The Lantis', $sanitizer->extractPrimaryArtist('The Lantis, Kunto Aji'));
        $this->assertSame('Icona Pop', $sanitizer->extractPrimaryArtist('Icona Pop feat. Charli XCX'));
        $this->assertSame('Lady Gaga', $sanitizer->extractPrimaryArtist('Lady Gaga & Bruno Mars'));
        $this->assertSame('Billie Eilish', $sanitizer->extractPrimaryArtist('Billie Eilish'));
    }

    public function test_chartlyrics_provider_resolves_lyrics_from_xml(): void
    {
        Http::fake([
            'http://api.chartlyrics.com/apiv1.asmx/SearchLyricDirect*' => Http::response(
                '<GetLyricResult><Lyric>They told him don\'t you ever come around here...</Lyric></GetLyricResult>',
                200
            ),
        ]);

        $provider = new ChartlyricsProvider;
        $lyrics = $provider->fetch('Beat It', 'Michael Jackson');

        $this->assertStringContainsString('They told him', $lyrics);
    }

    public function test_xlocal_provider_resolves_and_matches_lrc_files(): void
    {
        Storage::fake('local');

        Storage::disk('local')->put('lyrics/lrc/Pharrell Williams - Happy.lrc', '[00:01.00] Clean lyrics content');

        $provider = new XLocalProvider;

        $lyrics1 = $provider->fetch('Happy (From "Despicable Me 2")', 'Pharrell Williams');
        $this->assertStringContainsString('Clean lyrics content', $lyrics1);

        Storage::disk('local')->delete('lyrics/lrc/Pharrell Williams - Happy.lrc');
        Storage::disk('local')->put('lyrics/lrc/happy.lrc', '[00:01.00] Happy only content');

        $lyrics2 = $provider->fetch('Happy (From "Despicable Me 2")', 'Pharrell Williams');
        $this->assertStringContainsString('Happy only content', $lyrics2);
    }

    public function test_negative_cache_does_not_block_file_storage_hit(): void
    {
        Storage::fake('local');

        $station = RadioStation::create([
            'provider' => 'azuracast',
            'name' => 'Test Hits FM',
            'slug' => 'test-hits-fm',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
            'api_base_url' => 'https://demo.azuracast.com',
            'station_identifier' => 'test_station',
        ]);

        $filePath = 'lyrics/xlocal/'.md5('xlocal|happy|pharrell williams').'_happy_pharrell_williams.json';
        Storage::disk('local')->put($filePath, json_encode(['lyrics' => 'cached lyrics content']));

        // Simulate a prior upstream miss: negative cache for the 'auto' provider is set.
        Cache::put('lyrics_not_found:'.md5('auto|happy|pharrell williams'), true, 86400);

        $service = app(LyricsService::class);
        $lyrics = $service->getLyrics($station, 'Happy', 'Pharrell Williams');

        // File storage is checked before the negative cache, so a locally stored
        // lyric must still win even when a prior upstream fetch failed.
        $this->assertSame('cached lyrics content', $lyrics);
    }

    public function test_database_cache_match_is_case_insensitive(): void
    {
        Storage::fake('local');

        $station = RadioStation::create([
            'provider' => 'azuracast',
            'name' => 'Test Hits FM',
            'slug' => 'test-hits-fm',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
            'api_base_url' => 'https://demo.azuracast.com',
            'station_identifier' => 'test_station',
        ]);

        RadioLyricsCache::create([
            'artist' => 'Frances',
            'title' => "Don't Worry About Me",
            'lyrics' => 'db cached lyrics',
        ]);

        $service = app(LyricsService::class);
        $lyrics = $service->getLyrics($station, "don't worry about me", 'frances');

        $this->assertSame('db cached lyrics', $lyrics);
    }

    public function test_negative_cache_blocks_upstream_but_not_per_provider_file(): void
    {
        Storage::fake('local');

        $station = RadioStation::create([
            'provider' => 'azuracast',
            'name' => 'Test Hits FM',
            'slug' => 'test-hits-fm',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
            'api_base_url' => 'https://demo.azuracast.com',
            'station_identifier' => 'test_station',
        ]);

        // A prior miss on musixmatch must NOT block a locally present xlocal .lrc file.
        Cache::put('lyrics_not_found:'.md5('musixmatch|happy|pharrell williams'), true, 86400);
        Storage::disk('local')->put('lyrics/lrc/Pharrell Williams - Happy.lrc', '[00:10.00] local file lyrics');

        $service = app(LyricsService::class);
        $lyrics = $service->getLyrics($station, 'Happy', 'Pharrell Williams');

        $this->assertStringContainsString('local file lyrics', $lyrics);
    }

    public function test_synced_lrc_file_wins_over_plain_database_text(): void
    {
        Storage::fake('local');

        $station = RadioStation::create([
            'provider' => 'azuracast',
            'name' => 'Test Hits FM',
            'slug' => 'test-hits-fm',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
            'api_base_url' => 'https://demo.azuracast.com',
            'station_identifier' => 'test_station',
        ]);

        // A plain (timestamp-stripped) DB row — the player would render it static.
        RadioLyricsCache::create([
            'artist' => 'Frances',
            'title' => "Don't Worry About Me",
            'lyrics' => "I'll feel the fear for you\nI'll cry your tears for you",
        ]);

        // A synced .lrc file with timestamps — the player can highlight it.
        Storage::disk('local')->put(
            "lyrics/lrc/Don't Worry About Me - Frances.lrc",
            "[ti: Don't Worry About Me]\n[ar: Frances]\n[00:19.476] I'll feel the fear for you\n[00:22.314] I'll cry your tears for you"
        );

        $service = app(LyricsService::class);
        $result = $service->getLyricsWithSource($station, "Don't Worry About Me", 'Frances');

        $this->assertSame('xlocal-lrc', $result['source']);
        $this->assertStringContainsString('[00:19.476]', $result['lyrics']);

        // The stale plain DB row must be reconciled with the synced .lrc so the
        // metadata endpoint (which reads the DB directly) also serves timestamps.
        $dbRow = RadioLyricsCache::where('artist', 'Frances')
            ->where('title', "Don't Worry About Me")
            ->first();
        $this->assertStringContainsString('[00:19.476]', $dbRow->lyrics);
    }

    public function test_plain_database_text_is_fallback_when_no_lrc_file(): void
    {
        Storage::fake('local');

        $station = RadioStation::create([
            'provider' => 'azuracast',
            'name' => 'Test Hits FM',
            'slug' => 'test-hits-fm',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
            'api_base_url' => 'https://demo.azuracast.com',
            'station_identifier' => 'test_station',
        ]);

        RadioLyricsCache::create([
            'artist' => 'Frances',
            'title' => "Don't Worry About Me",
            'lyrics' => "I'll feel the fear for you\nI'll cry your tears for you",
        ]);

        $service = app(LyricsService::class);
        $result = $service->getLyricsWithSource($station, "Don't Worry About Me", 'Frances');

        $this->assertSame('database', $result['source']);
        $this->assertStringContainsString("I'll feel the fear for you", $result['lyrics']);
    }

    public function test_lyrics_force_retry_bypasses_negative_cache(): void
    {
        Storage::fake('local');
        Cache::flush();

        $station = RadioStation::create([
            'provider' => 'azuracast',
            'name' => 'Test Hits FM',
            'slug' => 'test-hits-fm',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
            'settings_json' => [
                'lyrics_enabled' => true,
                'lyrics_provider' => 'chartlyrics',
            ],
        ]);

        // First call fails upstream -> stores negative cache entry
        Http::fake([
            'http://api.chartlyrics.com/apiv1.asmx/SearchLyricDirect*' => Http::sequence()
                ->push('<GetLyricResult></GetLyricResult>', 200) // Empty = failure
                ->push('<GetLyricResult><Lyric>Retried lyrics content found</Lyric></GetLyricResult>', 200),
        ]);

        $service = app(LyricsService::class);

        // Initial lookup fails and gets negative cached
        $initial = $service->getLyricsWithSource($station, 'Test Song', 'Test Artist', false);
        $this->assertNull($initial['lyrics']);

        // Subsequent lookup without force hits negative cache (does not make HTTP call)
        $cachedMiss = $service->getLyricsWithSource($station, 'Test Song', 'Test Artist', false);
        $this->assertNull($cachedMiss['lyrics']);
        $this->assertSame('negative-cache', $cachedMiss['source']);

        // With force=1 via controller endpoint, negative cache is cleared and upstream retry succeeds
        $response = $this->getJson("/radio/{$station->id}/lyrics?title=Test+Song&artist=Test+Artist&force=1");
        $response->assertOk();
        $response->assertJsonPath('lyrics_source', 'chartlyrics');
        $this->assertStringContainsString('Retried lyrics content found', (string) $response->json('lyrics'));
    }
}
