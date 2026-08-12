<?php

namespace Tests\Feature\Profile;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Modules\Profile\Models\XLocalUserProfile;
use Modules\Profile\Services\XLocalProfileAggregatorService;
use Modules\Radio\Models\RadioStation;
use Modules\Reward\Models\XLocalListeningSession;
use Modules\Reward\Models\XLocalRewardEvent;
use Modules\Reward\Models\XLocalUserListeningStat;
use Modules\Reward\Models\XLocalUserRewardBalance;
use Tests\TestCase;

class ProfileAggregatorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The summary is cached by user id; RefreshDatabase resets ids between
        // tests, so the array cache must be cleared to avoid cross-test hits.
        Cache::flush();
    }

    protected function makeStation(string $slug): RadioStation
    {
        return RadioStation::create([
            'provider' => 'manual',
            'name' => ucwords(str_replace('-', ' ', $slug)),
            'slug' => $slug,
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => "https://stream.example.com/{$slug}.mp3",
        ]);
    }

    public function test_payload_contains_profile_rewards_stats_and_history(): void
    {
        $user = User::factory()->create(['name' => 'Andoru']);
        $profile = XLocalUserProfile::create([
            'user_id' => $user->id,
            'username' => 'andoru',
            'visibility' => 'public',
        ]);

        XLocalUserRewardBalance::create([
            'user_id' => $user->id,
            'points' => 120,
            'xp' => 250,
            'level' => 2,
        ]);

        XLocalUserListeningStat::create([
            'user_id' => $user->id,
            'total_seconds' => 0,
            'total_eligible_seconds' => 1800,
            'total_sessions' => 3,
            'unique_stations_count' => 2,
            'current_streak_days' => 4,
            'last_qualifying_date' => now(),
        ]);

        XLocalRewardEvent::create([
            'user_id' => $user->id,
            'type' => XLocalRewardEvent::TYPE_LISTENING_REWARD,
            'amount' => 10,
            'currency' => XLocalRewardEvent::CURRENCY_POINTS,
            'source' => 'listening_session',
            'reference_id' => 'ref-1',
            'created_at' => now(),
        ]);

        $payload = app(XLocalProfileAggregatorService::class)->payload($profile, $user);

        $this->assertSame('andoru', $payload['profile']['username']);
        $this->assertTrue($payload['profile']['is_owner']);
        $this->assertSame(120, $payload['rewards']['points']);
        $this->assertSame(1800, $payload['stats']['totalEligibleSeconds']);
        $this->assertCount(1, $payload['history']);
    }

    public function test_payload_includes_followed_and_recently_listened_stations(): void
    {
        $user = User::factory()->create();
        $profile = XLocalUserProfile::create([
            'user_id' => $user->id,
            'username' => 'andoru',
            'visibility' => 'public',
        ]);

        $favorite = $this->makeStation('favorite-fm');
        $recent = $this->makeStation('recent-fm');

        $user->followedStations()->attach($favorite);

        XLocalListeningSession::create([
            'user_id' => $user->id,
            'station_id' => $recent->id,
            'status' => XLocalListeningSession::STATUS_COMPLETED,
            'started_at' => now()->subHour(),
            'last_heartbeat_at' => now()->subHour(),
            'ended_at' => now()->subMinutes(30),
        ]);

        $payload = app(XLocalProfileAggregatorService::class)->payload($profile, $user);

        $this->assertCount(1, $payload['favoriteStations']);
        $this->assertSame('Favorite Fm', $payload['favoriteStations'][0]['name']);
        $this->assertCount(1, $payload['recentStations']);
        $this->assertSame('Recent Fm', $payload['recentStations'][0]['name']);
        $this->assertNotNull($payload['recentStations'][0]['last_listened_at']);
    }

    public function test_summary_returns_null_without_profile(): void
    {
        $user = User::factory()->create();

        $this->assertNull(app(XLocalProfileAggregatorService::class)->summary($user));
    }

    public function test_summary_returns_identity_level_points_and_streak(): void
    {
        $user = User::factory()->create(['name' => 'Andoru']);
        XLocalUserProfile::create([
            'user_id' => $user->id,
            'username' => 'andoru',
            'visibility' => 'private',
        ]);

        XLocalUserRewardBalance::create([
            'user_id' => $user->id,
            'points' => 55,
            'xp' => 90,
            'level' => 1,
        ]);

        XLocalUserListeningStat::create([
            'user_id' => $user->id,
            'total_seconds' => 0,
            'total_eligible_seconds' => 0,
            'total_sessions' => 0,
            'unique_stations_count' => 0,
            'current_streak_days' => 4,
        ]);

        $summary = app(XLocalProfileAggregatorService::class)->summary($user);

        $this->assertNotNull($summary);
        $this->assertSame('andoru', $summary['username']);
        $this->assertSame(1, $summary['level']);
        $this->assertSame(55, $summary['points']);
        $this->assertSame(4, $summary['current_streak_days']);
        $this->assertStringContainsString('/x/andoru', $summary['profile_url']);
    }
}
