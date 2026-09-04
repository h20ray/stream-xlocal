<?php

namespace Tests\Unit\Radio;

use Modules\Radio\Services\Analytics\TrackSanitizer;
use Tests\TestCase;

class TrackSanitizerTest extends TestCase
{
    protected TrackSanitizer $sanitizer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sanitizer = new TrackSanitizer;
    }

    public function test_converts_all_caps_to_smart_title_casing(): void
    {
        $sanitized = $this->sanitizer->sanitize(
            'DIE FOR YOU (REMIX)',
            'THE WEEKND'
        );

        $this->assertSame('Die For You (Remix)', $sanitized['title']);
        $this->assertSame('The Weeknd', $sanitized['artist']);
    }

    public function test_sanitizes_indonesian_all_caps_title(): void
    {
        $sanitized = $this->sanitizer->sanitize(
            'PRIMADONA',
            'ADIKARA'
        );

        $this->assertSame('Primadona', $sanitized['title']);
        $this->assertSame('Adikara', $sanitized['artist']);
    }

    public function test_sanitizes_beckys_so_hot_all_caps(): void
    {
        $sanitized = $this->sanitizer->sanitize(
            "BECKY'S SO HOT",
            'FLETCHER'
        );

        $this->assertSame("Becky's So Hot", $sanitized['title']);
        $this->assertSame('Fletcher', $sanitized['artist']);
    }

    public function test_strips_youtube_and_broadcast_noise(): void
    {
        $sanitized = $this->sanitizer->sanitize(
            'Blinding Lights (Official Video) [HD]',
            'The Weeknd'
        );

        $this->assertSame('Blinding Lights', $sanitized['title']);
        $this->assertSame('The Weeknd', $sanitized['artist']);
    }

    public function test_strips_redundant_artist_prefix_from_title(): void
    {
        $sanitized = $this->sanitizer->sanitize(
            'slchld - love is a mystery (Official Audio)',
            'slchld'
        );

        $this->assertSame('Love Is A Mystery', $sanitized['title']);
        $this->assertSame('Slchld', $sanitized['artist']);
    }

    public function test_sanitizes_mixed_caps_with_lowercase_ft_and_xcx_acronym(): void
    {
        $sanitized1 = $this->sanitizer->sanitize(
            'I Love It',
            'Icona Pop feat. Charli Xcx'
        );
        $this->assertSame('Icona Pop feat. Charli XCX', $sanitized1['artist']);

        $sanitized2 = $this->sanitizer->sanitize(
            'Penjaga Hati',
            'RIZKY FEBIAN ft. ADRIAN KHALIF'
        );
        $this->assertSame('Rizky Febian feat. Adrian Khalif', $sanitized2['artist']);
    }

    public function test_detects_version_type(): void
    {
        $this->assertSame('remix', $this->sanitizer->detectVersionType('Die For You (Remix)'));
        $this->assertSame('radio_edit', $this->sanitizer->detectVersionType('Starboy (Radio Edit)'));
        $this->assertSame('acoustic', $this->sanitizer->detectVersionType('Stay (Acoustic Version)'));
        $this->assertSame('original', $this->sanitizer->detectVersionType('Blinding Lights'));
    }

    public function test_extracts_base_title_for_parent_tracking(): void
    {
        $this->assertSame('Die For You', $this->sanitizer->extractBaseTitle('Die For You (Remix)'));
        $this->assertSame('Starboy', $this->sanitizer->extractBaseTitle('Starboy (Radio Edit)'));
        $this->assertSame('Save Your Tears', $this->sanitizer->extractBaseTitle('Save Your Tears (feat. Ariana Grande)'));
    }

    public function test_normalizes_plus_and_bracketed_plus_artist_separators(): void
    {
        $this->assertSame('Raisa & Ahmad Dhani', $this->sanitizer->normalizeArtistSeparators('Raisa [+] Ahmad Dhani'));
        $this->assertSame('Raisa & Ahmad Dhani', $this->sanitizer->normalizeArtistSeparators('Raisa + Ahmad Dhani'));

        $sanitized = $this->sanitizer->sanitize('Biar Menjadi Kenangan', 'Raisa [+] Ahmad Dhani');
        $this->assertSame('Raisa & Ahmad Dhani', $sanitized['artist']);
    }

    public function test_strips_named_remix_suffix_from_base_title(): void
    {
        $this->assertSame("Don't Worry About Me", $this->sanitizer->extractBaseTitle("Don't Worry About Me (T. Williams Remix)"));
        $this->assertSame('Sunny', $this->sanitizer->extractBaseTitle('Sunny [Riva Starr Remix]'));
        $this->assertSame('Die For You', $this->sanitizer->extractBaseTitle('Die For You (Remix)'));
        $this->assertSame('Sunny', $this->sanitizer->extractBaseTitle('Sunny (Riva Starr Remix)'));
    }

    public function test_sanitizes_tulus_gajah_correctly(): void
    {
        $sanitized = $this->sanitizer->sanitize('Tulus - Gajah', 'Tulus');
        $this->assertSame('Gajah', $sanitized['title']);
        $this->assertSame('Tulus', $sanitized['artist']);

        $sanitizedOverride = $this->sanitizer->sanitize('Gajah', 'Tulu');
        $this->assertSame('Tulus', $sanitizedOverride['artist']);
    }

    public function test_strips_now_playing_and_now_on_air_prefixes_with_various_spacing(): void
    {
        // Now Playing: without space before colon
        $sanitized1 = $this->sanitizer->sanitize('Now Playing: Bruno Mars - 24K Magic', '');
        $this->assertSame('24K Magic', $sanitized1['title']);
        $this->assertSame('Bruno Mars', $sanitized1['artist']);

        // Now Playing : with space before colon
        $sanitized2 = $this->sanitizer->sanitize('Now Playing : Bruno Mars - 24K Magic', '');
        $this->assertSame('24K Magic', $sanitized2['title']);
        $this->assertSame('Bruno Mars', $sanitized2['artist']);

        // Now On Air: in artist field
        $sanitized3 = $this->sanitizer->sanitize('Monokrom', 'Now On Air: Tulus');
        $this->assertSame('Monokrom', $sanitized3['title']);
        $this->assertSame('Tulus', $sanitized3['artist']);

        // Now On Air : with space before colon in artist field
        $sanitized4 = $this->sanitizer->sanitize('Monokrom', 'Now On Air : Tulus');
        $this->assertSame('Monokrom', $sanitized4['title']);
        $this->assertSame('Tulus', $sanitized4['artist']);

        // ALL CAPS with multiple spaces
        $sanitized5 = $this->sanitizer->sanitize('NOW ON AIR  :  Coldplay - Yellow', '');
        $this->assertSame('Yellow', $sanitized5['title']);
        $this->assertSame('Coldplay', $sanitized5['artist']);

        // Currently Playing - with hyphen
        $sanitized6 = $this->sanitizer->sanitize('Currently Playing - Adele - Easy On Me', '');
        $this->assertSame('Easy On Me', $sanitized6['title']);
        $this->assertSame('Adele', $sanitized6['artist']);

        // Indonesian radio tag Sedang Diputar :
        $sanitized7 = $this->sanitizer->sanitize('Sedang Diputar : Raisa - Kali Kedua', '');
        $this->assertSame('Kali Kedua', $sanitized7['title']);
        $this->assertSame('Raisa', $sanitized7['artist']);

        // Shorthand NP:
        $sanitized8 = $this->sanitizer->sanitize('NP: The Weeknd - Starboy', '');
        $this->assertSame('Starboy', $sanitized8['title']);
        $this->assertSame('The Weeknd', $sanitized8['artist']);

        // Station name prefix [Station] - Now Playing:
        $sanitized9 = $this->sanitizer->sanitize('[Prambors FM] - Now Playing : Justin Bieber - Peaches', '');
        $this->assertSame('Peaches', $sanitized9['title']);
        $this->assertSame('Justin Bieber', $sanitized9['artist']);

        // Trailing promo branding
        $sanitized10 = $this->sanitizer->sanitize('Taylor Swift - Cruel Summer - Listen live on Prambors FM', '');
        $this->assertSame('Cruel Summer', $sanitized10['title']);
        $this->assertSame('Taylor Swift', $sanitized10['artist']);
    }

    public function test_strips_radio_album_soundtrack_single_and_remaster_tags(): void
    {
        // Taylor Swift Alb. tag (the user's exact case)
        $s1 = $this->sanitizer->sanitize("All Too Well (Taylor's Version) (Alb.red Taylor's Version '2021)", 'Taylor Swift');
        $this->assertSame("All Too Well (Taylor's Version)", $s1['title']);
        $this->assertSame('Taylor Swift', $s1['artist']);

        // Bracketed Alb. tag
        $s2 = $this->sanitizer->sanitize('Cruel Summer [Alb. Lover]', 'Taylor Swift');
        $this->assertSame('Cruel Summer', $s2['title']);
        $this->assertSame('Taylor Swift', $s2['artist']);

        // OST tag
        $s3 = $this->sanitizer->sanitize('Takkan Berpaling Dari-Mu (Ost. Para Pencari Tuhan)', 'Rossa');
        $this->assertSame('Takkan Berpaling Dari-Mu', $s3['title']);
        $this->assertSame('Rossa', $s3['artist']);

        // Single tag with year
        $s4 = $this->sanitizer->sanitize('Tak Ingin Usai (Single 2022)', 'Keisya Levronka');
        $this->assertSame('Tak Ingin Usai', $s4['title']);
        $this->assertSame('Keisya Levronka', $s4['artist']);

        // Album Version tag
        $s5 = $this->sanitizer->sanitize('Hati-Hati di Jalan (Album Version)', 'Tulus');
        $this->assertSame('Hati-Hati di Jalan', $s5['title']);
        $this->assertSame('Tulus', $s5['artist']);

        // Remastered tag
        $s6 = $this->sanitizer->sanitize('In the End (2020 Remaster)', 'Linkin Park');
        $this->assertSame('In the End', $s6['title']);
        $this->assertSame('Linkin Park', $s6['artist']);

        // Rec. tag — the period is what distinguishes the tag from words like "Recording"
        $s7 = $this->sanitizer->sanitize('Matahariku (Rec. 2021)', 'Penyanyi');
        $this->assertSame('Matahariku', $s7['title']);
        $this->assertSame('Penyanyi', $s7['artist']);

        // Rel. tag
        $s8 = $this->sanitizer->sanitize('Bintang (Rel. 2019)', 'Penyanyi');
        $this->assertSame('Bintang', $s8['title']);
        $this->assertSame('Penyanyi', $s8['artist']);
    }

    public function test_preserves_bracketed_words_that_share_tag_prefixes(): void
    {
        // "rec" only reads as a tag with a period; "Recording" is a legit word.
        $s1 = $this->sanitizer->sanitize('Lagu (Recording Sessions 2021)', 'Penyanyi');
        $this->assertSame('Lagu (Recording Sessions 2021)', $s1['title']);
        $this->assertSame('Penyanyi', $s1['artist']);

        // "rel" only reads as a tag with a period; "Relaxing" is a legit word.
        $s2 = $this->sanitizer->sanitize('Dreams (Relaxing Piano)', 'Komposer');
        $this->assertSame('Dreams (Relaxing Piano)', $s2['title']);
        $this->assertSame('Komposer', $s2['artist']);

        // "alb" must not eat words like "Albatross".
        $s3 = $this->sanitizer->sanitize('Hujan (Albatross)', 'Penyanyi');
        $this->assertSame('Hujan (Albatross)', $s3['title']);
        $this->assertSame('Penyanyi', $s3['artist']);

        // "ost" must not eat words like "Ostrich".
        $s4 = $this->sanitizer->sanitize('Burung (Ostrich Tales)', 'Penyanyi');
        $this->assertSame('Burung (Ostrich Tales)', $s4['title']);
        $this->assertSame('Penyanyi', $s4['artist']);
    }

    public function test_strips_radio_automation_cue_and_custom_metadata_tags(): void
    {
        // User example: intro duration + mood + category and glued release year
        $s1 = $this->sanitizer->sanitize('Lesung Pipi (0.20.M.pop Indo)2023', 'Raim Laode');
        $this->assertSame('Lesung Pipi', $s1['title']);
        $this->assertSame('Raim Laode', $s1['artist']);

        // Intro duration + mood + dangdut category
        $s2 = $this->sanitizer->sanitize('Rungkad (0.15.F.Dangdut)', 'Happy Asmara');
        $this->assertSame('Rungkad', $s2['title']);
        $this->assertSame('Happy Asmara', $s2['artist']);

        // Intro duration only in parens
        $s3 = $this->sanitizer->sanitize('Komang (0.20)', 'Raim Laode');
        $this->assertSame('Komang', $s3['title']);

        $s4 = $this->sanitizer->sanitize('Komang (0:20)', 'Raim Laode');
        $this->assertSame('Komang', $s4['title']);

        // Intro cue markers with seconds
        $s5 = $this->sanitizer->sanitize('Tak Ingin Usai (Intro 0:15)', 'Keisya Levronka');
        $this->assertSame('Tak Ingin Usai', $s5['title']);

        $s6 = $this->sanitizer->sanitize('Tak Ingin Usai (Intro 15s)', 'Keisya Levronka');
        $this->assertSame('Tak Ingin Usai', $s6['title']);

        // Playout markers (Cold End, Fade Out, Intro)
        $s7 = $this->sanitizer->sanitize('Hati-Hati di Jalan (Cold End)', 'Tulus');
        $this->assertSame('Hati-Hati di Jalan', $s7['title']);

        $s8 = $this->sanitizer->sanitize('Hati-Hati di Jalan (Fade Out)', 'Tulus');
        $this->assertSame('Hati-Hati di Jalan', $s8['title']);

        // Category/rotation tags without intro duration
        $s9 = $this->sanitizer->sanitize('Membasuh (M.Pop Indo)2023', 'Hindia');
        $this->assertSame('Membasuh', $s9['title']);

        $s10 = $this->sanitizer->sanitize('Jiwa Yang Bersedih (Pop Indo)', 'Ghea Indrawari');
        $this->assertSame('Jiwa Yang Bersedih', $s10['title']);

        // Preserves musical version tags while stripping glued year
        $s11 = $this->sanitizer->sanitize('Die For You (Remix)2023', 'The Weeknd');
        $this->assertSame('Die For You (Remix)', $s11['title']);

        // Western / Barat category tags
        $s12 = $this->sanitizer->sanitize('Flowers (Barat)', 'Miley Cyrus');
        $this->assertSame('Flowers', $s12['title']);

        // Preserves directional words that contain barat
        $s13 = $this->sanitizer->sanitize('Kembara (Barat Daya)', 'Penyanyi');
        $this->assertSame('Kembara (Barat Daya)', $s13['title']);
    }

    public function test_duration_cue_never_swallows_a_version_qualifier(): void
    {
        // Regression: the automation-cue pattern used to swallow anything after the
        // duration, collapsing "(0.15 Slow Remix)" to the base title so the remix
        // silently merged into the original's chart row. A duration is only a cue
        // when followed by a station category token — a version qualifier survives
        // (as "(Slow Remix)"), so distinct versions stay distinct chart entries.
        $s1 = $this->sanitizer->sanitize('Berlari (0.15 Slow Remix)', 'Avicii');
        $this->assertSame('Berlari (Slow Remix)', $s1['title']);
        $this->assertSame('remix', $this->sanitizer->detectVersionType($s1['title']));

        $s2 = $this->sanitizer->sanitize('Kill Bill (0.05 remix)', 'SZA');
        $this->assertSame('Kill Bill (remix)', $s2['title']);
        $this->assertSame('remix', $this->sanitizer->detectVersionType($s2['title']));

        $s3 = $this->sanitizer->sanitize('Anthem (0.10 Live)', 'Example');
        $this->assertSame('Anthem (Live)', $s3['title']);
        $this->assertSame('live', $this->sanitizer->detectVersionType($s3['title']));

        // A named remix with an artist prefix is preserved whole.
        $s4 = $this->sanitizer->sanitize('Die For You (0.15 T. Williams Remix)', 'The Weeknd');
        $this->assertSame('Die For You (T. Williams Remix)', $s4['title']);
        $this->assertSame('remix', $this->sanitizer->detectVersionType($s4['title']));
    }

    public function test_category_tag_is_not_stripped_when_part_of_genuine_title_content(): void
    {
        // Regression: the "(Barat)"/"(Pop Indo)" category pattern once matched any
        // token sharing the prefix, over-stripping e.g. "(K-POP Version)". The tag
        // vocabulary is bounded, so these genuine parenthetical contents survive.
        $s1 = $this->sanitizer->sanitize('Dynamite (K-POP Version)', 'BTS');
        $this->assertSame('Dynamite (K-Pop Version)', $s1['title']);
        $this->assertSame('BTS', $s1['artist']);

        $s2 = $this->sanitizer->sanitize('Three Little Birds (Barat Barat)', 'Penyanyi');
        $this->assertSame('Three Little Birds (Barat Barat)', $s2['title']);

        // Sanity guard: K-pop followed by nothing is a legit single word, not a category.
        $s3 = $this->sanitizer->sanitize('Kpop Music (Dangdut)', 'Penyanyi');
        $this->assertSame('Kpop Music', $s3['title']);
    }

    public function test_bare_playout_markers_preserve_album_cut_meanings(): void
    {
        // Bare "(Fade)" / "(Outro)" / "(Intro)" are ambiguous and often carry real
        // album-cut meaning — only time-stamped or explicit cold/hot markers strip.
        $s1 = $this->sanitizer->sanitize('Island (Outro)', 'Artist');
        $this->assertSame('Island (Outro)', $s1['title']);

        $s2 = $this->sanitizer->sanitize('Lights Out (Intro)', 'Artist');
        $this->assertSame('Lights Out (Intro)', $s2['title']);

        $s3 = $this->sanitizer->sanitize('A Sky Full of Stars (Fade)', 'Artist');
        $this->assertSame('A Sky Full of Stars (Fade)', $s3['title']);

        // Time-stamped markers are unambiguous automation cues and still strip.
        $s4 = $this->sanitizer->sanitize('Island (Outro 20s)', 'Artist');
        $this->assertSame('Island', $s4['title']);

        // Explicit "Fade In"/"Fade Out"/"Cold End" still strip.
        $s5 = $this->sanitizer->sanitize('Island (Fade In)', 'Artist');
        $this->assertSame('Island', $s5['title']);
    }
}
