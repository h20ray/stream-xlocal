<?php

namespace Tests\Feature\Radio;

use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Modules\Radio\Models\RadioSongHistory;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Models\RadioTrack;
use Modules\Radio\Services\Analytics\ContentClassifier;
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
                'total_suggestions_count',
            ]);
    }

    public function test_admin_recategorizing_track_persists_exclusion_and_prevents_subsequent_song_history(): void
    {
        $parentTrack = RadioTrack::create([
            'canonical_title' => 'Rahasia Hati (New Version)',
            'canonical_artist' => 'Nidji',
            'slug' => 'nidji-rahasia-hati-new-version',
            'is_chart_excluded' => false,
        ]);

        $history = RadioSongHistory::create([
            'station_id' => $this->station->id,
            'title' => 'Rahasia Hati (New Version)',
            'artist' => 'Nidji',
            'content_type' => 'song',
            'track_id' => $parentTrack->id,
            'played_at' => now()->subDay(),
        ]);

        // Admin excludes the track (recategorize to promo)
        $response = $this->actingAs($this->admin)
            ->postJson('/admin/radio/analytics/recategorize', [
                'title' => 'Rahasia Hati (New Version)',
                'artist' => 'Nidji',
                'new_type' => 'promo',
            ]);

        $response->assertOk();

        // 1. History record updated
        $this->assertEquals('promo', $history->fresh()->content_type);

        // 2. Canonical track marked as excluded from chart
        $this->assertTrue($parentTrack->fresh()->is_chart_excluded);

        // 3. Sanitization rule created for content_type_override
        $this->assertDatabaseHas('radio_sanitization_rules', [
            'rule_type' => 'content_type_override',
            'pattern_from' => 'rahasia hati (new version)|nidji',
            'replacement_to' => 'promo',
        ]);

        // 4. When the station broadcasts that track again, pipeline classifies it as promo
        $classifier = app(ContentClassifier::class);
        $type = $classifier->classify('Rahasia Hati (New Version)', 'Nidji');
        $this->assertEquals('promo', $type);
    }

    public function test_admin_recategorizing_empty_artist_does_not_exclude_unrelated_song_track(): void
    {
        $songTrack = RadioTrack::create([
            'canonical_title' => 'Intro',
            'canonical_artist' => 'The xx',
            'slug' => 'the-xx-intro',
            'is_chart_excluded' => false,
        ]);

        $sweeperHistory = RadioSongHistory::create([
            'station_id' => $this->station->id,
            'title' => 'Intro',
            'artist' => '',
            'content_type' => 'song',
            'played_at' => now()->subDay(),
        ]);

        $response = $this->actingAs($this->admin)
            ->postJson('/admin/radio/analytics/recategorize', [
                'title' => 'Intro',
                'artist' => '',
                'new_type' => 'sweeper',
            ]);

        $response->assertOk();

        // Sweeper history updated to sweeper
        $this->assertEquals('sweeper', $sweeperHistory->fresh()->content_type);

        // Song track by The xx must NOT be marked as excluded
        $this->assertFalse($songTrack->fresh()->is_chart_excluded);
    }
}
