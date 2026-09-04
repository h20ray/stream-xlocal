<?php

namespace Tests\Feature;

use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Banner\Models\Banner;
use Modules\Radio\Models\RadioStation;
use Modules\Reward\Models\XLocalRewardEvent;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_staff_users_can_visit_the_dashboard(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin->value,
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));
        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->has('summary')
            ->has('summary.radio')
            ->has('summary.banner')
            ->has('summary.gamification')
            ->has('summary.platform')
            ->has('summary.activity_streams')
        );
    }

    public function test_staff_users_can_see_accurate_online_stations_and_cross_module_summary(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin->value,
        ]);

        $initialStations = RadioStation::count();
        $initialOnline = RadioStation::where('status', 'published')->where('health_status', 'healthy')->count();

        // 1 published healthy station (online)
        RadioStation::create([
            'name' => 'Healthy Radio',
            'slug' => 'healthy-radio',
            'status' => 'published',
            'health_status' => 'healthy',
            'stream_url' => 'https://stream.example.com/live',
            'provider' => 'manual',
        ]);

        // 1 published offline station
        RadioStation::create([
            'name' => 'Offline Radio',
            'slug' => 'offline-radio',
            'status' => 'published',
            'health_status' => 'offline',
            'stream_url' => 'https://stream.example.com/offline',
            'provider' => 'manual',
        ]);

        // 1 draft station
        RadioStation::create([
            'name' => 'Draft Radio',
            'slug' => 'draft-radio',
            'status' => 'draft',
            'health_status' => 'healthy',
            'stream_url' => 'https://stream.example.com/draft',
            'provider' => 'manual',
        ]);

        // 1 active banner
        Banner::create([
            'title' => 'Summer Promo',
            'image_url' => '/images/banner.jpg',
            'link_url' => 'https://example.com',
            'is_active' => true,
            'click_count' => 15,
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));
        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->where('summary.radio.total_stations', $initialStations + 3)
            ->where('summary.radio.online_stations', $initialOnline + 1)
            ->where('summary.banner.total_banners', 1)
            ->where('summary.banner.active_banners', 1)
            ->where('summary.platform.distribution.radio', fn ($val) => is_int($val))
            ->where('summary.platform.distribution.banner', fn ($val) => is_int($val))
            ->where('summary.platform.distribution.reward', fn ($val) => is_int($val))
        );

        $props = $response->viewData('page')['props'];
        $dist = $props['summary']['platform']['distribution'];
        // Share is normalized to a percentage; each channel is an integer share.
        foreach ($dist as $share) {
            $this->assertGreaterThanOrEqual(0, $share);
            $this->assertLessThanOrEqual(100, $share);
        }
    }

    public function test_admins_receive_reward_analytics_when_present(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);

        // Seed a reward event the analytics service will surface.
        $listener = User::factory()->create(['role' => UserRole::User->value]);
        XLocalRewardEvent::create([
            'user_id' => $listener->id,
            'type' => XLocalRewardEvent::TYPE_LISTENING_REWARD,
            'amount' => 50,
            'currency' => XLocalRewardEvent::CURRENCY_XP,
            'source' => 'test',
            'reference_id' => 'test-reward-admin-'.$listener->id,
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));
        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->where('rewardVisible', true)
            ->has('summary.gamification')
            ->has('summary.activity_streams.row_one')
        );
    }

    public function test_radio_manager_receives_masked_reward_data(): void
    {
        $radioManager = User::factory()->create(['role' => UserRole::RadioManager->value]);

        $listener = User::factory()->create(['role' => UserRole::User->value]);
        XLocalRewardEvent::create([
            'user_id' => $listener->id,
            'type' => XLocalRewardEvent::TYPE_LISTENING_REWARD,
            'amount' => 999,
            'currency' => XLocalRewardEvent::CURRENCY_XP,
            'source' => 'test',
            'reference_id' => 'test-reward-masked-'.$listener->id,
        ]);

        $response = $this->actingAs($radioManager)->get(route('dashboard'));
        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->where('rewardVisible', false)
            // Reward metrics are sanitized to zero for non-reward.view staff.
            ->where('summary.gamification.total_xp', 0)
            ->where('summary.gamification.total_coins', 0)
            // No reward activity leaks into the ledger.
            ->where('summary.activity_streams.row_one', [])
            ->where('summary.activity_streams.row_two', [])
            // Platform reach excludes hidden reward audience.
            ->where('summary.platform.total_audience', fn ($val) => is_int($val) && $val >= 0)
        );
    }

    public function test_refresh_query_parameter_invalidates_cached_summary(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin->value,
        ]);

        $initialStations = RadioStation::count();
        $initialOnline = RadioStation::where('status', 'published')->where('health_status', 'healthy')->count();

        // Initial fetch - cached with initial stations
        $this->actingAs($admin)->get(route('dashboard'));

        // Add station while cached
        RadioStation::create([
            'name' => 'New Station',
            'slug' => 'new-station',
            'status' => 'published',
            'health_status' => 'healthy',
            'stream_url' => 'https://stream.example.com/new',
            'provider' => 'manual',
        ]);

        // Fetch without refresh - still cached
        $cachedResponse = $this->actingAs($admin)->get(route('dashboard'));
        $cachedResponse->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->where('summary.radio.total_stations', $initialStations)
        );

        // Fetch with ?refresh=1 - cache busted
        $response = $this->actingAs($admin)->get(route('dashboard', ['refresh' => 1]));
        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->where('summary.radio.total_stations', $initialStations + 1)
            ->where('summary.radio.online_stations', $initialOnline + 1)
        );
    }

    public function test_regular_users_are_redirected_from_dashboard_to_profile(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::User->value,
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));
        $response->assertRedirect(route('profile.me'));
    }

    public function test_profile_me_redirects_to_personal_profile_page(): void
    {
        $user = User::factory()->create([
            'name' => 'John Doe',
            'role' => UserRole::User->value,
        ]);

        $response = $this->actingAs($user)->get(route('profile.me'));
        $response->assertRedirect();
        $this->assertStringContainsString('/x/', $response->headers->get('Location') ?? '');
    }
}
