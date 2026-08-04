<?php

namespace Tests\Unit\Radio;

use Illuminate\Support\Facades\Http;
use Modules\Radio\Services\Analytics\ItunesTrackLookup;
use Tests\TestCase;

class ItunesTrackLookupTest extends TestCase
{
    protected ItunesTrackLookup $lookup;

    protected function setUp(): void
    {
        parent::setUp();
        $this->lookup = app(ItunesTrackLookup::class);
    }

    public function test_prioritizes_original_track_over_remix_when_searching_original_title(): void
    {
        Http::fake([
            'https://itunes.apple.com/search*' => Http::response([
                'results' => [
                    [
                        'trackId' => 1445048779,
                        'trackName' => "Don't Worry About Me (T. Williams Remix)",
                        'artistName' => 'Frances',
                        'collectionName' => "Don't Worry About Me (Remixes) - EP",
                        'artworkUrl100' => 'https://example.com/remix-art.jpg',
                    ],
                    [
                        'trackId' => 1440893973,
                        'trackName' => "Don't Worry About Me",
                        'artistName' => 'Frances',
                        'collectionName' => "Things I've Never Said (Deluxe)",
                        'artworkUrl100' => 'https://example.com/original-art.jpg',
                    ],
                ],
            ], 200),
        ]);

        $result = $this->lookup->lookup("Don't Worry About Me", 'Frances');

        $this->assertNotNull($result);
        $this->assertSame(1440893973, $result['trackId']);
        $this->assertSame("Don't Worry About Me", $result['trackName']);
        $this->assertSame("Things I've Never Said (Deluxe)", $result['collectionName']);
    }

    public function test_prioritizes_remix_track_when_searching_remix_title(): void
    {
        Http::fake([
            'https://itunes.apple.com/search*' => Http::response([
                'results' => [
                    [
                        'trackId' => 1440893973,
                        'trackName' => "Don't Worry About Me",
                        'artistName' => 'Frances',
                        'collectionName' => "Things I've Never Said (Deluxe)",
                    ],
                    [
                        'trackId' => 1445048779,
                        'trackName' => "Don't Worry About Me (T. Williams Remix)",
                        'artistName' => 'Frances',
                        'collectionName' => "Don't Worry About Me (Remixes) - EP",
                    ],
                ],
            ], 200),
        ]);

        $result = $this->lookup->lookup("Don't Worry About Me (T. Williams Remix)", 'Frances');

        $this->assertNotNull($result);
        $this->assertSame(1445048779, $result['trackId']);
        $this->assertSame("Don't Worry About Me (T. Williams Remix)", $result['trackName']);
    }
}
