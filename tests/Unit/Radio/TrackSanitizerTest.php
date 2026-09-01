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
}
