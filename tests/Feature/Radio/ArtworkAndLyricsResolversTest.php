<?php

namespace Tests\Feature\Radio;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Modules\Radio\Services\Analytics\TrackSanitizer;
use Modules\Radio\Services\Artwork\ArtworkSearchStrategyBuilder;
use Modules\Radio\Services\Artwork\ItunesArtworkResolver;
use Modules\Radio\Services\Artwork\TextNormalizer;
use Modules\Radio\Services\Lyrics\ChartlyricsProvider;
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
}
