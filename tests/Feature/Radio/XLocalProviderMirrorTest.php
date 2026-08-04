<?php

namespace Tests\Feature\Radio;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Modules\Radio\Services\Lyrics\XLocalProvider;
use Tests\TestCase;

class XLocalProviderMirrorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_mirror_hits_station_scoped_lyrics_endpoint(): void
    {
        Http::fake([
            'https://radio.xlocal.id/radio/my-station/lyrics*' => Http::response([
                'lyrics' => "I'll feel the fear for you",
            ], 200),
        ]);

        config(['filesystems.production_storage_url' => 'https://radio.xlocal.id']);

        $provider = new XLocalProvider;
        $lyrics = $provider->fetch('Don\'t Worry About Me', 'Frances', null, 'my-station');

        $this->assertSame("I'll feel the fear for you", $lyrics);
        Storage::disk('local')->assertExists('lyrics/lrc/Frances - Don\'t Worry About Me.lrc');
    }

    public function test_mirror_uses_correct_url_not_api_prefix(): void
    {
        Http::fake([
            'https://radio.xlocal.id/radio/my-station/lyrics*' => Http::response([
                'lyrics' => 'mirrored lyrics',
            ], 200),
        ]);

        config(['filesystems.production_storage_url' => 'https://radio.xlocal.id']);

        $provider = new XLocalProvider;
        $provider->fetch('Happy', 'Pharrell Williams', null, 'my-station');

        Http::assertSent(fn ($request) => str_contains($request->url(), '/radio/my-station/lyrics'));
        Http::assertNotSent(fn ($request) => str_contains($request->url(), '/api/radio/lyrics'));
    }

    public function test_mirror_returns_null_on_404(): void
    {
        Http::fake([
            'https://radio.xlocal.id/radio/my-station/lyrics*' => Http::response([], 404),
        ]);

        config(['filesystems.production_storage_url' => 'https://radio.xlocal.id']);

        $provider = new XLocalProvider;
        $lyrics = $provider->fetch('Missing', 'Nobody', null, 'my-station');

        $this->assertNull($lyrics);
    }

    public function test_mirror_does_not_overwrite_existing_lrc_file(): void
    {
        Http::fake([
            'https://radio.xlocal.id/radio/my-station/lyrics*' => Http::response([
                'lyrics' => "Run fast from my day job\nplain mirror text",
            ], 200),
        ]);

        config(['filesystems.production_storage_url' => 'https://radio.xlocal.id']);

        // A locally uploaded synced .lrc already exists.
        Storage::disk('local')->put(
            'lyrics/lrc/Frances - Don\'t Worry About Me.lrc',
            "[ti:Don't Worry About Me]\n[ar:Frances]\n[00:16.855] Run fast from my day job",
        );

        $provider = new XLocalProvider;
        $lyrics = $provider->fetch(
            "Don't Worry About Me",
            'Frances',
            null,
            'my-station',
        );

        // The existing synced .lrc wins over the mirror; no overwrite happens.
        $this->assertStringContainsString('[00:16.855]', $lyrics);
        Http::assertNotSent(fn ($request) => str_contains($request->url(), '/radio/my-station/lyrics'));
        $this->assertStringContainsString(
            '[00:16.855]',
            Storage::disk('local')->get(
                "lyrics/lrc/Frances - Don't Worry About Me.lrc",
            ),
        );
    }

    public function test_mirror_skips_write_when_lrc_exists_but_local_match_misses(): void
    {
        // A file exists locally but under a name findLocalLyrics won't match.
        Storage::disk('local')->put(
            'lyrics/lrc/Some other name.lrc',
            '[00:16.855] existing synced content',
        );

        Http::fake([
            'https://radio.xlocal.id/radio/my-station/lyrics*' => Http::response([
                'lyrics' => 'plain mirror text',
            ], 200),
        ]);

        config(['filesystems.production_storage_url' => 'https://radio.xlocal.id']);

        $provider = new XLocalProvider;
        $lyrics = $provider->fetch('Song', 'Artist', null, 'my-station');

        $this->assertSame('plain mirror text', $lyrics);

        // The mirror writes its own file but must not touch unrelated .lrc files.
        Storage::disk('local')->assertExists('lyrics/lrc/Artist - Song.lrc');
        $this->assertSame(
            '[00:16.855] existing synced content',
            Storage::disk('local')->get('lyrics/lrc/Some other name.lrc'),
        );
    }

    public function test_mirror_is_skipped_without_station_slug(): void
    {
        Http::fake([
            'https://radio.xlocal.id/*' => Http::response(['lyrics' => 'should not be reached'], 200),
        ]);

        config(['filesystems.production_storage_url' => 'https://radio.xlocal.id']);

        $provider = new XLocalProvider;
        $lyrics = $provider->fetch('Happy', 'Pharrell Williams');

        $this->assertNull($lyrics);
        Http::assertNothingSent();
    }
}
