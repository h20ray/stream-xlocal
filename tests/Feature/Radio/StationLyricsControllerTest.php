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

    public function test_can_get_lyric_content_by_filename(): void
    {
        Storage::disk('local')->put("lyrics/lrc/Don't Worry About Me - Frances.lrc", "[00:10.00]Don't worry about me");

        $response = $this->actingAs($this->admin)->getJson("/admin/radio/plugins/lyrics/content/Don't%20Worry%20About%20Me%20-%20Frances.lrc");

        $response->assertStatus(200);
        $response->assertJson([
            'filename' => "Don't Worry About Me - Frances.lrc",
            'content' => "[00:10.00]Don't worry about me",
        ]);
    }

    public function test_scan_lyrics_recognizes_three_part_hh_mm_ss_timestamps(): void
    {
        Storage::disk('local')->put('lyrics/lrc/Give It Up.lrc', "[ti:Give It Up]\n[00:01:50.170] (Just give it up)\n[00:02:15.540] (Go babe, just give it up)");

        $response = $this->actingAs($this->admin)->postJson('/admin/radio/plugins/lyrics/scan');

        $response->assertStatus(200);
        $response->assertJson([
            'total' => 1,
            'valid' => 1,
            'static' => 0,
            'invalid' => 0,
        ]);
    }

    public function test_scan_lyrics_flags_dummy_all_zero_timestamps_as_static(): void
    {
        Storage::disk('local')->put('lyrics/lrc/9duck - Loving you came easy.lrc', "[ti:Loving you came easy]\n[00:0] Line 1\n[00:0] Line 2\n[00:0] Line 3");

        $response = $this->actingAs($this->admin)->postJson('/admin/radio/plugins/lyrics/scan');

        $response->assertStatus(200);
        $response->assertJson([
            'total' => 1,
            'valid' => 0,
            'static' => 1,
            'invalid' => 0,
        ]);
    }

    public function test_scan_lyrics_rejects_invalid_status_filter(): void
    {
        $response = $this->actingAs($this->admin)->postJson('/admin/radio/plugins/lyrics/scan', [
            'status' => 'banana',
        ]);

        $response->assertStatus(422);
    }

    public function test_scan_lyrics_caps_per_page(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            Storage::disk('local')->put("lyrics/lrc/Song {$i}.lrc", "[ti:Song {$i}]\n[00:10.00] Line {$i} one\n[00:11.00] Line {$i} two");
        }

        $response = $this->actingAs($this->admin)->postJson('/admin/radio/plugins/lyrics/scan', [
            'per_page' => 9999,
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('per_page', 200);
        $this->assertCount(5, $response->json('results'));
    }

    public function test_scan_lyrics_paginates_and_filters(): void
    {
        Storage::disk('local')->put('lyrics/lrc/Alpha.lrc', "[ti:Alpha]\n[00:10.00] Alpha line one\n[00:11.00] Alpha line two");
        Storage::disk('local')->put('lyrics/lrc/Beta.lrc', "[ti:Beta]\n[00:20.00] Beta line one\n[00:21.00] Beta line two");
        Storage::disk('local')->put('lyrics/lrc/Static.lrc', "[ti:Static]\n[00:0] Dummy one\n[00:0] Dummy two");

        $response = $this->actingAs($this->admin)->postJson('/admin/radio/plugins/lyrics/scan', [
            'status' => 'valid',
            'per_page' => 1,
            'page' => 2,
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('filtered_total', 2);
        $response->assertJsonPath('last_page', 2);
        $response->assertJsonPath('current_page', 2);
        $response->assertJsonCount(1, 'results');
        $this->assertSame('Beta.lrc', $response->json('results.0.filename'));
    }

    public function test_scan_lyrics_filters_by_search(): void
    {
        Storage::disk('local')->put('lyrics/lrc/Alpha.lrc', "[ti:Alpha]\n[00:10.00] Alpha line one\n[00:11.00] Alpha line two");
        Storage::disk('local')->put('lyrics/lrc/Beta.lrc', "[ti:Beta]\n[00:20.00] Beta line one\n[00:21.00] Beta line two");

        $response = $this->actingAs($this->admin)->postJson('/admin/radio/plugins/lyrics/scan', [
            'search' => 'alpha',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('filtered_total', 1);
        $this->assertSame('Alpha.lrc', $response->json('results.0.filename'));
    }
}
