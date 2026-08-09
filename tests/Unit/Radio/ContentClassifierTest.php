<?php

namespace Tests\Unit\Radio;

use Illuminate\Support\Facades\Http;
use Modules\Radio\Services\Analytics\ContentClassifier;
use Tests\TestCase;

class ContentClassifierTest extends TestCase
{
    protected ContentClassifier $classifier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->classifier = app(ContentClassifier::class);
    }

    public function test_classifies_station_branding_and_taglines(): void
    {
        $type = $this->classifier->classify(
            'Indonesia No.1 Hit Music Station',
            'PRAMBORS',
            'Prambors FM'
        );

        $this->assertSame('station_id', $type);
    }

    public function test_classifies_spot_ads(): void
    {
        $type = $this->classifier->classify(
            'SPOTBAPENDA DKI VS PEMBEBASAN POKOK 2026',
            'SPOTBAPENDA DKI VS PEMBEBASAN POKOK 2026'
        );

        $this->assertSame('ad_spot', $type);
    }

    public function test_classifies_station_promos(): void
    {
        $type = $this->classifier->classify(
            'PC PROMO CAPT EDA',
            'PC PROMO CAPT EDA'
        );

        $this->assertSame('promo', $type);
    }

    public function test_classifies_automation_cue_codes(): void
    {
        $type = $this->classifier->classify(
            'MUDE',
            '001'
        );

        $this->assertSame('cue_code', $type);
    }

    public function test_classifies_sweepers_and_jingles(): void
    {
        $type = $this->classifier->classify(
            'FEMAL - SWEEPER TAGLINE VS MID MALE-FEMALE',
            'SWEEPER TAGLINE VS MID MALE'
        );

        $this->assertSame('sweeper', $type);
    }

    public function test_classifies_standard_music_tracks(): void
    {
        $type = $this->classifier->classify(
            'DIE FOR YOU (REMIX)',
            'THE WEEKND'
        );

        $this->assertSame('song', $type);
    }

    public function test_classifies_indonesian_song_versions_as_songs(): void
    {
        $type1 = $this->classifier->classify(
            'SEMPURNA (VERSI AKUSTIK)',
            'ANDRA AND THE BACKBONE'
        );
        $this->assertSame('song', $type1);

        $type2 = $this->classifier->classify(
            'KANGEN (VERSI BARU)',
            'DEWA 19'
        );
        $this->assertSame('song', $type2);
    }

    public function test_classifies_version_automation_sweepers(): void
    {
        $type = $this->classifier->classify(
            'ZENON VERSI JINGLE SHORT',
            'AUTOMATION CUT'
        );
        $this->assertSame('sweeper', $type);
    }

    public function test_real_songs_with_keyword_substrings_are_not_misclassified(): void
    {
        $songs = [
            ['Talking to the Moon', 'Bruno Mars', 'sweeper'],
            ['Radioactive', 'Imagine Dragons', 'station_id'],
            ['Bed', 'Nicki Minaj', 'sweeper'],
            ['Identity', 'The Offspring', 'sweeper'],
            ['Spotlight', 'Jennifer Hudson', 'ad_spot'],
            ['Radio', 'Beyonce', 'station_id'],
        ];

        // Titles "BED" and "RADIO" are contested automation-keyword hits, so the
        // classifier asks the iTunes catalog for a tiebreaker. Fake the catalog
        // so the test is deterministic and never touches the network.
        Http::fake(function ($request) {
            $term = (string) $request['term'];

            $hits = [
                'Nicki Minaj Bed' => ['trackName' => 'Bed', 'artistName' => 'Nicki Minaj', 'trackId' => 1583283732],
                'Beyonce Radio' => ['trackName' => 'Radio', 'artistName' => 'Beyonce', 'trackId' => 32533673],
            ];

            return isset($hits[$term])
                ? Http::response(['resultCount' => 1, 'results' => [$hits[$term]]])
                : Http::response(['resultCount' => 0, 'results' => []]);
        });

        foreach ($songs as [$title, $artist]) {
            $this->assertSame(
                'song',
                $this->classifier->classify($title, $artist),
                "Expected '{$title}' by {$artist} to classify as a song."
            );
        }
    }

    public function test_real_song_exact_title_match_wins_with_itunes_tiebreaker(): void
    {
        Http::fake([
            'itunes.apple.com/search*' => Http::response([
                'resultCount' => 1,
                'results' => [
                    [
                        'trackName' => 'Bed',
                        'artistName' => 'Nicki Minaj',
                        'trackId' => 1583283732,
                    ],
                ],
            ]),
        ]);

        $this->assertSame('song', $this->classifier->classify('BED', 'NICKI MINAJ'));
    }

    public function test_automation_keyword_in_artist_with_exact_title_still_classifies_as_sweeper(): void
    {
        $type = $this->classifier->classify(
            'FEMAL - SWEEPER TAGLINE VS MID MALE-FEMALE',
            'SWEEPER TAGLINE VS MID MALE'
        );
        $this->assertSame('sweeper', $type);
    }

    public function test_automation_keyword_in_title_alone_does_not_match(): void
    {
        $type = $this->classifier->classify(
            'SWEEPER TAGLINE VS MID MALE',
            'AUTOMATION CUT'
        );
        $this->assertSame('sweeper', $type);
    }

    public function test_compound_spot_code_without_space_still_classifies_as_ad_spot(): void
    {
        $type = $this->classifier->classify(
            'SPOTBAPENDA DKI VS PEMBEBASAN POKOK 2026',
            'SPOTBAPENDA DKI VS PEMBEBASAN POKOK 2026'
        );
        $this->assertSame('ad_spot', $type);
    }

    public function test_identical_fields_without_itunes_match_stays_ad_spot(): void
    {
        Http::fake([
            'itunes.apple.com/search*' => Http::response([
                'resultCount' => 0,
                'results' => [],
            ]),
        ]);

        $type = $this->classifier->classify(
            'Non Song Broadcast Segment',
            'Non Song Broadcast Segment'
        );
        $this->assertSame('ad_spot', $type);
    }

    public function test_identical_fields_with_itunes_match_is_song(): void
    {
        Http::fake([
            'itunes.apple.com/search*' => Http::response([
                'resultCount' => 1,
                'results' => [
                    [
                        'trackName' => 'Dive',
                        'artistName' => 'Ed Sheeran',
                        'trackId' => 1440862868,
                    ],
                ],
            ]),
        ]);

        $type = $this->classifier->classify(
            'Dive',
            'Dive'
        );
        $this->assertSame('song', $type);
    }

    public function test_classifies_news_bulletins(): void
    {
        Http::fake([
            'itunes.apple.com/search*' => Http::response([
                'resultCount' => 0,
                'results' => [],
            ]),
        ]);

        $cases = [
            ['Insert News Chelsea vs. Ac Milan vs. 1', 'Insert News Chelsea vs. Ac Milan vs. 1'],
            ['BREAKING: Gempa Magnitudo 5.2', 'News Desk'],
            ['BERITA OLAHRAGA HARI INI', ''],
        ];

        foreach ($cases as [$title, $artist]) {
            $this->assertSame(
                'news',
                $this->classifier->classify($title, $artist),
                "Expected '{$title}' / '{$artist}' to classify as news."
            );
        }
    }

    public function test_news_keyword_in_artist_alone_is_news(): void
    {
        Http::fake([
            'itunes.apple.com/search*' => Http::response([
                'resultCount' => 0,
                'results' => [],
            ]),
        ]);

        $type = $this->classifier->classify(
            'Update Pagi',
            'NEWS UPDATE'
        );
        $this->assertSame('news', $type);
    }

    public function test_classifies_vs_and_screen_titles_as_news_or_ad_spot(): void
    {
        Http::fake([
            'itunes.apple.com/search*' => Http::response([
                'resultCount' => 0,
                'results' => [],
            ]),
        ]);

        $this->assertSame(
            'ad_spot',
            $this->classifier->classify('Adrek Loket Screen vs. General', 'Adrek Loket Screen vs. General')
        );

        $this->assertSame(
            'news',
            $this->classifier->classify('Pot Chelsea vs. Ac Milan vs. Pro', 'Pot Chelsea vs. Ac Milan vs. Pro')
        );
    }
}
