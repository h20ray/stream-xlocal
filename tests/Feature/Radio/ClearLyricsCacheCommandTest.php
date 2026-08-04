<?php

namespace Tests\Feature\Radio;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Modules\Radio\Models\RadioLyricsCache;
use Tests\TestCase;

class ClearLyricsCacheCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_clear_lyrics_cache_command_truncates_db_and_clears_file_cache(): void
    {
        Storage::fake('local');

        RadioLyricsCache::create([
            'artist' => 'Frances',
            'title' => "Don't Worry About Me",
            'lyrics' => 'Plain static text',
        ]);

        Storage::disk('local')->put('lyrics/xlocal/test.json', json_encode(['lyrics' => 'test']));
        Storage::disk('local')->put('lyrics/lrc/Don\'t Worry About Me - Frances.lrc', '[00:01.00] test');

        $this->artisan('radio:clear-lyrics-cache')
            ->assertExitCode(0);

        $this->assertSame(0, RadioLyricsCache::count());
        $this->assertFalse(Storage::disk('local')->exists('lyrics/xlocal/test.json'));
        // Uploaded .lrc library must be preserved
        $this->assertTrue(Storage::disk('local')->exists('lyrics/lrc/Don\'t Worry About Me - Frances.lrc'));
    }

    public function test_clear_lyrics_cache_command_with_specific_artist_and_title(): void
    {
        RadioLyricsCache::create([
            'artist' => 'Frances',
            'title' => "Don't Worry About Me",
            'lyrics' => 'Plain static text 1',
        ]);

        RadioLyricsCache::create([
            'artist' => 'Robin Schulz',
            'title' => 'Sugar',
            'lyrics' => 'Plain static text 2',
        ]);

        $this->artisan('radio:clear-lyrics-cache', [
            '--artist' => 'Frances',
            '--title' => "Don't Worry About Me",
        ])->assertExitCode(0);

        $this->assertSame(1, RadioLyricsCache::count());
        $this->assertDatabaseMissing('radio_lyrics_cache', [
            'artist' => 'Frances',
        ]);
        $this->assertDatabaseHas('radio_lyrics_cache', [
            'artist' => 'Robin Schulz',
        ]);
    }
}
