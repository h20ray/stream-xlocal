<?php

namespace Tests\Feature\Radio;

use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Modules\Radio\Models\RadioSongHistory;
use Modules\Radio\Models\RadioStation;
use Tests\TestCase;

class MetadataClassificationOperationsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected RadioStation $station;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->admin = User::factory()->create([
            'role' => UserRole::Admin,
        ]);

        $this->station = RadioStation::create([
            'provider' => 'azuracast',
            'name' => 'Hits FM',
            'slug' => 'hits-fm',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://demo.azuracast.com/radio/8010/radio.mp3',
        ]);
    }

    public function test_admin_can_fetch_classification_items(): void
    {
        RadioSongHistory::create([
            'station_id' => $this->station->id,
            'title' => 'SPOT BAPENDA 2026',
            'artist' => 'SPOT BAPENDA 2026',
            'content_type' => 'ad_spot',
            'played_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)
            ->getJson('/admin/radio/analytics/classification-items?type=ad_spot');

        // The items payload renders immediately and never blocks on the iTunes
        // catalog lookup; suggestion fields start null and hydrate via the
        // dedicated suggestions endpoint.
        $response->assertOk()
            ->assertJsonFragment([
                'title' => 'SPOT BAPENDA 2026',
                'content_type' => 'ad_spot',
                'play_count' => 1,
                'catalog_match_found' => null,
                'suggested_type' => null,
            ]);
    }

    public function test_admin_can_fetch_async_classification_suggestions(): void
    {
        Http::fake([
            'https://itunes.apple.com/search*' => Http::response([
                'resultCount' => 1,
                'results' => [
                    [
                        'trackName' => 'Gajah',
                        'artistName' => 'Tulus',
                    ],
                ],
            ]),
        ]);

        RadioSongHistory::create([
            'station_id' => $this->station->id,
            'title' => 'Gajah',
            'artist' => 'Tulus',
            'content_type' => 'song',
            'played_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)
            ->getJson('/admin/radio/analytics/classification-suggestions?type=song');

        $response->assertOk()
            ->assertJsonFragment([
                'title' => 'Gajah',
                'artist' => 'Tulus',
                'catalog_match_found' => true,
                'suggested_type' => null,
            ]);
    }

    public function test_suggestion_skips_wrong_artist_and_picks_real_track(): void
    {
        // iTunes relevance-ranking can surface a different artist's same-named
        // track above the real one (e.g. "Slchld Love Is A Mystery" → Robbie
        // Dupree first). The lookup must skip the wrong-artist result and pick
        // the actual track by the searched artist.
        Http::fake([
            'https://itunes.apple.com/search*' => Http::response([
                'resultCount' => 2,
                'results' => [
                    [
                        'trackName' => 'Love is a Mystery (Remastered)',
                        'artistName' => 'Robbie Dupree',
                    ],
                    [
                        'trackName' => 'love is a mystery',
                        'artistName' => 'slchld',
                    ],
                ],
            ]),
        ]);

        RadioSongHistory::create([
            'station_id' => $this->station->id,
            'title' => 'Love Is A Mystery',
            'artist' => 'Slchld',
            'content_type' => 'song',
            'played_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)
            ->getJson('/admin/radio/analytics/classification-suggestions?type=song');

        $response->assertOk()
            ->assertJsonFragment([
                'title' => 'Love Is A Mystery',
                'artist' => 'Slchld',
                'catalog_match_found' => true,
                'suggested_type' => null,
            ]);
    }

    public function test_admin_can_recategorize_metadata_and_auto_create_sanitization_rule(): void
    {
        RadioSongHistory::create([
            'station_id' => $this->station->id,
            'title' => 'Misclassified Jingle',
            'artist' => 'Prambors FM',
            'content_type' => 'ad_spot',
            'played_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)
            ->postJson('/admin/radio/analytics/recategorize', [
                'title' => 'Misclassified Jingle',
                'artist' => 'Prambors FM',
                'new_type' => 'sweeper',
            ]);

        $response->assertOk()
            ->assertJson([
                'updated_records' => 1,
            ]);

        $this->assertDatabaseHas('radio_song_history', [
            'title' => 'Misclassified Jingle',
            'content_type' => 'sweeper',
        ]);

        $this->assertDatabaseHas('radio_sanitization_rules', [
            'pattern_from' => 'misclassified jingle',
            'replacement_to' => 'Misclassified Jingle',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_recategorize_metadata_to_news(): void
    {
        RadioSongHistory::create([
            'station_id' => $this->station->id,
            'title' => 'BREAKING: Update Pagi',
            'artist' => 'News Desk',
            'content_type' => 'song',
            'played_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)
            ->postJson('/admin/radio/analytics/recategorize', [
                'title' => 'BREAKING: Update Pagi',
                'artist' => 'News Desk',
                'new_type' => 'news',
            ]);

        $response->assertOk()
            ->assertJson([
                'updated_records' => 1,
            ]);

        $this->assertDatabaseHas('radio_song_history', [
            'title' => 'BREAKING: Update Pagi',
            'content_type' => 'news',
        ]);

        // Non-song types must not pollute the track_variant sanitizer map.
        $this->assertDatabaseMissing('radio_sanitization_rules', [
            'pattern_from' => 'breaking: update pagi',
        ]);
    }

    public function test_admin_can_recategorize_metadata_with_null_or_empty_artist(): void
    {
        RadioSongHistory::create([
            'station_id' => $this->station->id,
            'title' => 'Station ID Jingle',
            'artist' => '',
            'content_type' => 'song',
            'played_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)
            ->postJson('/admin/radio/analytics/recategorize', [
                'title' => 'Station ID Jingle',
                'artist' => null,
                'new_type' => 'station_id',
            ]);

        $response->assertOk()
            ->assertJson([
                'updated_records' => 1,
            ]);

        $this->assertDatabaseHas('radio_song_history', [
            'title' => 'Station ID Jingle',
            'content_type' => 'station_id',
        ]);
    }

    public function test_admin_can_merge_duplicate_tracks(): void
    {
        $primaryHistory = RadioSongHistory::create([
            'station_id' => $this->station->id,
            'title' => 'Gajah',
            'artist' => 'Tulus',
            'content_type' => 'song',
            'played_at' => now()->subHour(),
        ]);

        $secondaryHistory = RadioSongHistory::create([
            'station_id' => $this->station->id,
            'title' => 'Gajah (Remix)',
            'artist' => 'Tulus',
            'content_type' => 'song',
            'played_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)
            ->postJson('/admin/radio/analytics/merge-tracks', [
                'primary_title' => 'Gajah',
                'primary_artist' => 'Tulus',
                'secondary_items' => [
                    [
                        'title' => 'Gajah (Remix)',
                        'artist' => 'Tulus',
                    ],
                ],
            ]);

        $response->assertOk()
            ->assertJson([
                'merged_records' => 1,
            ]);

        $this->assertDatabaseHas('radio_tracks', [
            'canonical_title' => 'Gajah',
            'canonical_artist' => 'Tulus',
            'play_count' => 2,
        ]);

        $this->assertDatabaseHas('radio_track_variants', [
            'variant_title' => 'Gajah (Remix)',
            'variant_artist' => 'Tulus',
        ]);
    }

    public function test_admin_can_fetch_global_suggestions_across_all_database_records(): void
    {
        Http::fake([
            'https://itunes.apple.com/search*' => Http::response([
                'resultCount' => 0,
                'results' => [],
            ]),
        ]);

        RadioSongHistory::create([
            'station_id' => $this->station->id,
            'title' => 'Unmatched Custom Spot',
            'artist' => 'Local Sponsor',
            'content_type' => 'song',
            'played_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)
            ->getJson('/admin/radio/analytics/classification-items?type=song&only_suggestions=1');

        $response->assertOk()
            ->assertJsonFragment([
                'title' => 'Unmatched Custom Spot',
                'suggested_type' => 'ad_spot',
            ])
            ->assertJsonStructure([
                'data',
                'current_page',
                'last_page',
                'total',
                'total_suggestions_count',
            ]);
    }
}
