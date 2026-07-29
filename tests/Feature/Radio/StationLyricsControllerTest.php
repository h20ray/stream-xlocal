<?php

namespace Tests\Feature\Radio;

use App\Models\Setting;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StationLyricsControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Setting::set('lyrics_plugin_enabled', 'true');

        $this->admin = User::factory()->create([
            'role' => UserRole::Admin,
        ]);
    }

    public function test_lyrics_manager_renders_with_max_file_uploads(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/radio/plugins/lyrics');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('radio/LyricsManager')
            ->has('files')
            ->has('max_file_uploads')
        );
    }

    public function test_upload_lyric_file_preserves_song_titles_and_handles_case_insensitive_extensions(): void
    {
        $file1 = UploadedFile::fake()->create('Artist - Song (Live).lrc', 10, 'text/plain');
        $file2 = UploadedFile::fake()->create('Track [Remix] & Feature.LRC', 10, 'text/plain');

        $response = $this->actingAs($this->admin)->postJson('/admin/radio/plugins/lyrics/upload', [
            'files' => [$file1, $file2],
            'overwrite' => 'true',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'success',
            'uploaded' => 2,
            'skipped' => 0,
            'failed' => 0,
        ]);

        Storage::disk('local')->assertExists('lyrics/lrc/Artist - Song (Live).lrc');
        Storage::disk('local')->assertExists('lyrics/lrc/Track [Remix] & Feature.LRC');
    }

    public function test_check_lyric_duplicates_finds_existing_files(): void
    {
        Storage::disk('local')->put('lyrics/lrc/Song (Demo).lrc', 'lyrics content');

        $response = $this->actingAs($this->admin)->postJson('/admin/radio/plugins/lyrics/check-duplicates', [
            'files' => ['Song (Demo).lrc', 'New Song.lrc'],
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'duplicates' => ['Song (Demo).lrc'],
        ]);
    }

    public function test_delete_lyric_file_removes_file_from_storage(): void
    {
        Storage::disk('local')->put('lyrics/lrc/DeleteMe.lrc', 'test');

        $response = $this->actingAs($this->admin)->delete('/admin/radio/plugins/lyrics/DeleteMe.lrc');

        $response->assertStatus(302);
        Storage::disk('local')->assertMissing('lyrics/lrc/DeleteMe.lrc');
    }
}
