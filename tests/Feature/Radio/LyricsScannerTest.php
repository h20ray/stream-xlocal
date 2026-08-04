<?php

namespace Tests\Feature\Radio;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Modules\Radio\Services\Lyrics\LyricsScanner;
use Tests\TestCase;

class LyricsScannerTest extends TestCase
{
    use RefreshDatabase;

    private LyricsScanner $scanner;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->scanner = app(LyricsScanner::class);
    }

    public function test_classifies_valid_static_and_invalid_files(): void
    {
        Storage::disk('local')->put('lyrics/lrc/Valid.lrc', "[ti:Valid]\n[00:10.00] line one\n[00:11.00] line two");
        Storage::disk('local')->put('lyrics/lrc/Static.lrc', "[ti:Static]\n[00:0] dummy one\n[00:0] dummy two");
        Storage::disk('local')->put('lyrics/lrc/Empty.lrc', '');
        Storage::disk('local')->put('lyrics/lrc/not-a-lyric.txt', 'just a text file');

        $result = $this->scanner->scan('all', null, 1, 50);

        $this->assertSame(3, $result['total']);
        $this->assertSame(1, $result['valid']);
        $this->assertSame(1, $result['static']);
        $this->assertSame(1, $result['invalid']);
        $this->assertSame(3, $result['filtered_total']);
        $this->assertCount(3, $result['results']);
    }

    public function test_results_window_is_bounded_to_page_size(): void
    {
        for ($i = 1; $i <= 100; $i++) {
            Storage::disk('local')->put("lyrics/lrc/Song {$i}.lrc", "[ti:Song {$i}]\n[00:10.00] line one\n[00:11.00] line two");
        }

        $result = $this->scanner->scan('all', null, 1, 2);

        $this->assertSame(100, $result['filtered_total']);
        $this->assertCount(2, $result['results']);
        $this->assertSame(100, $result['total']);
    }

    public function test_status_filter_restricts_results_but_keeps_corpus_totals(): void
    {
        Storage::disk('local')->put('lyrics/lrc/Valid.lrc', "[ti:Valid]\n[00:10.00] line one\n[00:11.00] line two");
        Storage::disk('local')->put('lyrics/lrc/Static.lrc', "[ti:Static]\n[00:0] dummy");

        $result = $this->scanner->scan('valid', null, 1, 50);

        $this->assertSame(2, $result['total']);
        $this->assertSame(1, $result['valid']);
        $this->assertSame(1, $result['static']);
        $this->assertSame(1, $result['filtered_total']);
        $this->assertSame('Valid.lrc', $result['results'][0]['filename']);
    }

    public function test_search_combines_with_status_filter(): void
    {
        Storage::disk('local')->put('lyrics/lrc/Alpha.lrc', "[ti:Alpha]\n[00:10.00] line one\n[00:11.00] line two");
        Storage::disk('local')->put('lyrics/lrc/Alpha Static.lrc', "[ti:Alpha]\n[00:0] dummy");
        Storage::disk('local')->put('lyrics/lrc/Beta.lrc', "[ti:Beta]\n[00:20.00] line one\n[00:21.00] line two");

        $result = $this->scanner->scan('valid', 'alpha', 1, 50);

        $this->assertSame(1, $result['filtered_total']);
        $this->assertSame('Alpha.lrc', $result['results'][0]['filename']);
    }

    public function test_out_of_range_page_is_clamped_to_last_page(): void
    {
        Storage::disk('local')->put('lyrics/lrc/Alpha.lrc', "[ti:Alpha]\n[00:10.00] line one\n[00:11.00] line two");
        Storage::disk('local')->put('lyrics/lrc/Beta.lrc', "[ti:Beta]\n[00:20.00] line one\n[00:21.00] line two");

        $result = $this->scanner->scan('all', null, 99, 1);

        $this->assertSame(2, $result['current_page']);
        $this->assertSame(2, $result['last_page']);
    }

    public function test_hh_mm_ss_and_one_digit_second_timestamps_are_valid(): void
    {
        Storage::disk('local')->put('lyrics/lrc/Extended.lrc', "[ti:Extended]\n[00:01:50.170] (Just give it up)\n[00:02:15.540] (Go babe)");
        Storage::disk('local')->put('lyrics/lrc/NoteBurner.lrc', "[ti:NoteBurner]\n[00:0] 01. Line one\n[00:1] Line two\n[00:2] Line three");

        $result = $this->scanner->scan('all', null, 1, 50);

        $this->assertSame(2, $result['valid']);
        $this->assertSame(0, $result['static']);
        $this->assertSame(2, $result['filtered_total']);
        $this->assertSame('Extended.lrc', $result['results'][0]['filename']);
        $this->assertSame('NoteBurner.lrc', $result['results'][1]['filename']);
    }
}
