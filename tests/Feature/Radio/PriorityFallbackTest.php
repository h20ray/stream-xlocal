<?php

namespace Tests\Feature\Radio;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Models\RadioStationPromotion;
use Tests\TestCase;

class PriorityFallbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_fallback_candidates_prioritizes_promoted_stations(): void
    {
        // 1. Create ordinary station
        $normalStation = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Regular Station',
            'slug' => 'regular-station',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://example.com/regular.mp3',
        ]);

        // 2. Create featured / promoted station
        $featuredStation = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Featured Priority Station',
            'slug' => 'featured-priority-station',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://example.com/featured.mp3',
        ]);

        RadioStationPromotion::create([
            'station_id' => $featuredStation->id,
            'type' => 'featured',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDay(),
            'priority' => 10,
        ]);

        // 3. Create verified station
        $verifiedStation = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Verified Priority Station',
            'slug' => 'verified-priority-station',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://example.com/verified.mp3',
        ]);

        RadioStationPromotion::create([
            'station_id' => $verifiedStation->id,
            'type' => 'verified',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDay(),
            'priority' => 5,
        ]);

        // Query with limit = 2
        $response = $this->getJson(route('radio.fallback-candidates', ['limit' => 2]));

        $response->assertOk();
        $response->assertJsonStructure(['stations']);
        $stations = $response->json('stations');

        $this->assertCount(2, $stations);
        $stationIds = array_column($stations, 'id');
        $this->assertContains($featuredStation->id, $stationIds);
        $this->assertContains($verifiedStation->id, $stationIds);
    }

    public function test_fallback_candidates_excludes_specified_station_id(): void
    {
        $failedStation = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Failed Station',
            'slug' => 'failed-station',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://example.com/failed.mp3',
        ]);

        $backupStation = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Backup Station',
            'slug' => 'backup-station',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://example.com/backup.mp3',
        ]);

        $response = $this->getJson(route('radio.fallback-candidates', [
            'exclude_id' => $failedStation->id,
            'limit' => 5,
        ]));

        $response->assertOk();
        $stations = $response->json('stations');
        $stationIds = array_column($stations, 'id');

        $this->assertNotContains($failedStation->id, $stationIds);
        $this->assertContains($backupStation->id, $stationIds);
    }

    public function test_fallback_candidates_ignores_private_or_draft_stations(): void
    {
        $privateStation = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Private Station',
            'slug' => 'private-station',
            'status' => 'draft',
            'visibility' => 'private',
            'stream_url' => 'https://example.com/private.mp3',
        ]);

        RadioStationPromotion::create([
            'station_id' => $privateStation->id,
            'type' => 'featured',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDay(),
            'priority' => 10,
        ]);

        $response = $this->getJson(route('radio.fallback-candidates'));

        $response->assertOk();
        $stations = $response->json('stations');
        $stationIds = array_column($stations, 'id');

        $this->assertNotContains($privateStation->id, $stationIds);
    }

    public function test_fallback_candidates_fills_with_public_stations_when_promoted_pool_is_small(): void
    {
        // One promoted station and several ordinary public stations.
        $promoted = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Promoted Station',
            'slug' => 'promoted-station',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://example.com/promoted.mp3',
        ]);

        RadioStationPromotion::create([
            'station_id' => $promoted->id,
            'type' => 'featured',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDay(),
            'priority' => 10,
        ]);

        $fillers = [];

        for ($i = 0; $i < 3; $i++) {
            $fillers[] = RadioStation::create([
                'provider' => 'manual',
                'name' => "Filler Station {$i}",
                'slug' => "filler-station-{$i}",
                'status' => 'published',
                'visibility' => 'public',
                'stream_url' => "https://example.com/filler-{$i}.mp3",
            ]);
        }

        $response = $this->getJson(route('radio.fallback-candidates', ['limit' => 3]));

        $response->assertOk();
        $stations = $response->json('stations');
        $stationIds = array_column($stations, 'id');

        // The promoted station must be present and the limit must be honored
        // with distinct ids (filler path must not duplicate or under-fill).
        $this->assertCount(3, $stations);
        $this->assertContains($promoted->id, $stationIds);
        $this->assertSameSize($stationIds, array_unique($stationIds));
    }

    public function test_fallback_candidates_is_throttled(): void
    {
        // Create enough public stations to satisfy the default limit.
        for ($i = 0; $i < 6; $i++) {
            RadioStation::create([
                'provider' => 'manual',
                'name' => "Station {$i}",
                'slug' => "station-{$i}",
                'status' => 'published',
                'visibility' => 'public',
                'stream_url' => "https://example.com/s-{$i}.mp3",
            ]);
        }

        // 30 requests/minute is the throttle limit; the 31st must be rejected.
        for ($i = 0; $i < 30; $i++) {
            $this->getJson(route('radio.fallback-candidates'));
        }

        $response = $this->getJson(route('radio.fallback-candidates'));
        $response->assertStatus(429);
    }
}
