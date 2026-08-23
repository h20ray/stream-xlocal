<?php

namespace Tests\Feature\Reward;

use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Radio\Models\RadioStation;
use Modules\Reward\Models\XLocalListeningSession;
use Tests\TestCase;

class XLocalRewardSessionsAdminTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected User $regularUser;

    protected RadioStation $station;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $this->regularUser = User::factory()->create(['role' => UserRole::User]);

        $this->station = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Sessions Test Station',
            'slug' => 'sessions-test-station',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://stream.example.com/radio.mp3',
        ]);
    }

    public function test_admin_can_view_sessions_user_list(): void
    {
        $this->createSession($this->regularUser, [
            'status' => XLocalListeningSession::STATUS_ACTIVE,
            'sequence_number' => 5,
            'eligible_seconds' => 300,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->get('/admin/reward/sessions');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('reward/admin/Sessions')
            ->has('users.data', 1)
            ->where('users.data.0.id', $this->regularUser->id)
            ->where('users.data.0.total_sessions', 1)
            ->where('users.data.0.active_sessions_count', 1)
            ->where('users.data.0.last_heartbeat_at', fn ($value): bool => is_string($value))
            ->has('stats')
        );
    }

    public function test_admin_can_filter_users_by_invalid_session_status(): void
    {
        $invalidUser = User::factory()->create();
        $this->createSession($invalidUser, ['status' => XLocalListeningSession::STATUS_INVALID]);
        $this->createSession($this->regularUser, ['status' => XLocalListeningSession::STATUS_ACTIVE]);

        $response = $this->actingAs($this->adminUser)
            ->get('/admin/reward/sessions?status='.XLocalListeningSession::STATUS_INVALID);

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->has('users.data', 1)
            ->where('users.data.0.id', $invalidUser->id)
            ->where('filters.status', XLocalListeningSession::STATUS_INVALID)
        );
    }

    public function test_admin_can_search_sessions_users_by_validated_text(): void
    {
        $matchingUser = User::factory()->create([
            'name' => 'Needle Listener',
            'email' => 'listener@example.test',
        ]);
        $this->createSession($matchingUser);
        $this->createSession($this->regularUser);

        $response = $this->actingAs($this->adminUser)
            ->get('/admin/reward/sessions?search=Needle');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->has('users.data', 1)
            ->where('users.data.0.id', $matchingUser->id)
            ->where('filters.search', 'Needle')
        );
    }

    public function test_search_must_be_a_bounded_string(): void
    {
        $this->actingAs($this->adminUser)
            ->from('/admin/reward/sessions')
            ->get('/admin/reward/sessions?search[]=invalid')
            ->assertRedirect('/admin/reward/sessions')
            ->assertSessionHasErrors('search');

        $this->actingAs($this->adminUser)
            ->from('/admin/reward/sessions')
            ->get('/admin/reward/sessions?search='.str_repeat('a', 256))
            ->assertRedirect('/admin/reward/sessions')
            ->assertSessionHasErrors('search');
    }

    public function test_unsupported_status_is_rejected(): void
    {
        $this->actingAs($this->adminUser)
            ->from('/admin/reward/sessions')
            ->get('/admin/reward/sessions?status=unknown')
            ->assertRedirect('/admin/reward/sessions')
            ->assertSessionHasErrors('status');
    }

    public function test_user_id_must_be_an_existing_integer(): void
    {
        $this->actingAs($this->adminUser)
            ->from('/admin/reward/sessions')
            ->get('/admin/reward/sessions?user_id=malformed')
            ->assertRedirect('/admin/reward/sessions')
            ->assertSessionHasErrors('user_id');

        $this->actingAs($this->adminUser)
            ->from('/admin/reward/sessions')
            ->get('/admin/reward/sessions?user_id=999999')
            ->assertRedirect('/admin/reward/sessions')
            ->assertSessionHasErrors('user_id');
    }

    public function test_user_overview_includes_pagination_metadata_beyond_fifteen_users(): void
    {
        $users = User::factory()->count(16)->create();

        foreach ($users as $user) {
            $this->createSession($user);
        }

        $response = $this->actingAs($this->adminUser)
            ->get('/admin/reward/sessions');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->has('users.data', 15)
            ->where('users.current_page', 1)
            ->where('users.per_page', 15)
            ->where('users.total', 16)
            ->where('users.last_page', 2)
            ->where('users.next_page_url', fn ($value): bool => is_string($value))
        );
    }

    public function test_admin_can_request_specific_user_sessions_modal_payload(): void
    {
        $session = $this->createSession($this->regularUser, [
            'status' => XLocalListeningSession::STATUS_ACTIVE,
            'sequence_number' => 8,
            'eligible_seconds' => 600,
            'rewarded_seconds' => 600,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->get("/admin/reward/sessions?user_id={$this->regularUser->id}");

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('reward/admin/Sessions')
            ->where('selectedUser.id', $this->regularUser->id)
            ->where('selectedUser.total_sessions', 1)
            ->where('selectedUser.sessions_returned', 1)
            ->where('selectedUser.sessions_limit', 50)
            ->where('selectedUser.sessions_has_more', false)
            ->where('selectedUser.sessions_truncated', false)
            ->has('selectedUserSessions.data', 1)
            ->where('selectedUserSessions.data.0.id', $session->id)
            ->where('selectedUserSessions.total', 1)
            ->where('selectedUserSessions.current_page', 1)
        );
    }

    public function test_selected_user_session_payload_reports_truncation_after_fifty_sessions(): void
    {
        for ($index = 0; $index < 51; $index++) {
            $this->createSession($this->regularUser, [
                'started_at' => now()->subMinutes(60)->addSeconds($index),
                'last_heartbeat_at' => now()->subMinutes(60)->addSeconds($index),
            ]);
        }

        $response = $this->actingAs($this->adminUser)
            ->get("/admin/reward/sessions?user_id={$this->regularUser->id}");

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->where('selectedUser.total_sessions', 51)
            ->where('selectedUser.sessions_returned', 50)
            ->where('selectedUser.sessions_limit', 50)
            ->where('selectedUser.sessions_has_more', true)
            ->where('selectedUser.sessions_truncated', true)
            ->has('selectedUserSessions.data', 50)
            ->where('selectedUserSessions.total', 51)
            ->where('selectedUserSessions.last_page', 2)
        );
    }

    public function test_selected_user_sessions_are_paginated_beyond_fifty_records(): void
    {
        for ($index = 0; $index < 55; $index++) {
            $this->createSession($this->regularUser, [
                'last_heartbeat_at' => now()->subMinutes(60)->addSeconds($index),
            ]);
        }

        $response = $this->actingAs($this->adminUser)
            ->get("/admin/reward/sessions?user_id={$this->regularUser->id}&session_page=2");

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->where('selectedUser.total_sessions', 55)
            ->where('filters.session_page', 2)
            ->has('selectedUserSessions.data', 5)
            ->where('selectedUserSessions.current_page', 2)
            ->where('selectedUserSessions.last_page', 2)
            ->where('selectedUserSessions.per_page', 50)
            ->where('selectedUserSessions.total', 55)
            ->where('selectedUserSessions.prev_page_url', fn ($value): bool => is_string($value))
            ->where('selectedUserSessions.next_page_url', null)
        );
    }

    public function test_second_page_of_user_overview_returns_remaining_users(): void
    {
        $users = User::factory()->count(16)->create();

        foreach ($users as $user) {
            $this->createSession($user);
        }

        $response = $this->actingAs($this->adminUser)
            ->get('/admin/reward/sessions?page=2');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->has('users.data', 1)
            ->where('users.current_page', 2)
            ->where('users.last_page', 2)
        );
    }

    public function test_session_page_must_be_a_positive_integer(): void
    {
        $this->actingAs($this->adminUser)
            ->from('/admin/reward/sessions')
            ->get('/admin/reward/sessions?session_page=malformed')
            ->assertRedirect('/admin/reward/sessions')
            ->assertSessionHasErrors('session_page');

        $this->actingAs($this->adminUser)
            ->from('/admin/reward/sessions')
            ->get('/admin/reward/sessions?session_page=0')
            ->assertRedirect('/admin/reward/sessions')
            ->assertSessionHasErrors('session_page');
    }

    public function test_partial_session_detail_request_skips_overview_props_and_queries(): void
    {
        $this->createSession($this->regularUser);
        $page = $this->actingAs($this->adminUser)
            ->get('/admin/reward/sessions')
            ->assertOk()
            ->viewData('page');
        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->get("/admin/reward/sessions?user_id={$this->regularUser->id}", [
            'X-Inertia' => 'true',
            'X-Inertia-Partial-Component' => 'reward/admin/Sessions',
            'X-Inertia-Partial-Data' => 'selectedUser,selectedUserSessions,filters',
            'X-Inertia-Version' => $page['version'],
        ]);

        $response->assertOk();
        $payload = json_decode((string) $response->getContent(), true, flags: JSON_THROW_ON_ERROR);
        $queries = implode('\n', array_column(DB::getQueryLog(), 'query'));

        $this->assertArrayHasKey('selectedUser', $payload['props']);
        $this->assertArrayHasKey('selectedUserSessions', $payload['props']);
        $this->assertArrayNotHasKey('users', $payload['props']);
        $this->assertArrayNotHasKey('stats', $payload['props']);
        $this->assertStringNotContainsString('sum(', strtolower($queries));
        $this->assertStringNotContainsString('active_sessions_count', $queries);
    }

    public function test_guest_must_authenticate_to_view_sessions_monitor(): void
    {
        $this->get('/admin/reward/sessions')
            ->assertRedirect('/login');
    }

    public function test_non_admin_cannot_view_sessions_monitor(): void
    {
        $this->actingAs($this->regularUser)
            ->get('/admin/reward/sessions')
            ->assertForbidden();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createSession(User $user, array $attributes = []): XLocalListeningSession
    {
        return XLocalListeningSession::create(array_merge([
            'user_id' => $user->id,
            'station_id' => $this->station->id,
            'status' => XLocalListeningSession::STATUS_COMPLETED,
            'started_at' => now()->subMinutes(10),
            'last_heartbeat_at' => now(),
            'ended_at' => now(),
            'sequence_number' => 1,
            'eligible_seconds' => 60,
            'rewarded_seconds' => 0,
        ], $attributes));
    }
}
