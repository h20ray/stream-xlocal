<?php

namespace Tests\Feature\Radio;

use App\Models\User;
use App\UserRole;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Modules\News\Enums\NewsroomRole;
use Modules\Radio\Models\RadioStation;
use Tests\TestCase;

class AdminStationTeamTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected RadioStation $station;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->station = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Prambors FM',
            'slug' => 'prambors',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://live.pramborsfm.com/stream',
        ]);
    }

    private function storeUrl(): string
    {
        return route('admin.radio.stations.team.store', ['id' => $this->station->id]);
    }

    private function memberUrl(string $name, User $user): string
    {
        return route('admin.radio.stations.team.'.$name, ['id' => $this->station->id, 'user' => $user->id]);
    }

    public function test_admin_can_add_an_existing_account_as_manager(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $this->actingAs($this->admin)
            ->post($this->storeUrl(), ['email' => $user->email, 'access' => 'manager'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertTrue($this->station->managers()->where('users.id', $user->id)->exists());
        $this->assertSame(UserRole::RadioManager, $user->fresh()->role);
        $this->assertSame(NewsroomRole::Owner, $this->station->newsroomRoleFor($user));
    }

    public function test_unknown_email_asks_before_creating_an_account(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.radio.stations.edit', ['id' => $this->station->id]))
            ->post($this->storeUrl(), ['email' => 'nobody@example.com', 'access' => 'manager'])
            ->assertSessionHasErrors('create_account');

        $this->assertDatabaseMissing('users', ['email' => 'nobody@example.com']);
    }

    public function test_confirmed_unknown_email_gets_an_account_and_an_invite(): void
    {
        Notification::fake();

        $this->actingAs($this->admin)
            ->post($this->storeUrl(), ['email' => 'Reporter@Example.com', 'access' => 'author', 'create_account' => true])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $user = User::where('email', 'reporter@example.com')->firstOrFail();

        $this->assertSame(UserRole::User, $user->role);
        $this->assertNull($user->email_verified_at);
        $this->assertSame(NewsroomRole::Author, $this->station->newsroomRoleFor($user));
        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_finishing_the_invite_reset_verifies_the_email(): void
    {
        Notification::fake();

        $this->actingAs($this->admin)
            ->post($this->storeUrl(), ['email' => 'editor@example.com', 'access' => 'editor', 'create_account' => true]);

        $user = User::where('email', 'editor@example.com')->firstOrFail();
        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token): bool {
            $token = $notification->token;

            return true;
        });

        auth()->logout();

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'N3w-Strong-Pass!word',
            'password_confirmation' => 'N3w-Strong-Pass!word',
        ])->assertSessionHasNoErrors();

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_admin_can_switch_a_manager_to_a_newsroom_role(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $this->actingAs($this->admin)->post($this->storeUrl(), ['email' => $user->email, 'access' => 'manager']);

        $this->actingAs($this->admin)
            ->put($this->memberUrl('update', $user), ['access' => 'contributor'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertFalse($this->station->managers()->where('users.id', $user->id)->exists());
        $this->assertSame(NewsroomRole::Contributor, $this->station->newsroomRoleFor($user));
        $this->assertSame(UserRole::User, $user->fresh()->role);
    }

    public function test_admin_can_remove_a_member(): void
    {
        $manager = User::factory()->create(['role' => UserRole::RadioManager]);
        $this->station->managers()->attach($manager->id, ['role' => 'manager']);

        $this->actingAs($this->admin)
            ->delete($this->memberUrl('destroy', $manager))
            ->assertRedirect();

        $this->assertNull($this->station->newsroomRoleFor($manager));
        $this->assertSame(UserRole::User, $manager->fresh()->role);
    }

    public function test_resend_invite_only_for_pending_members(): void
    {
        Notification::fake();
        $pending = User::factory()->unverified()->create();
        $active = User::factory()->create();
        $this->station->teamMembers()->attach($pending->id, ['newsroom_role' => 'editor']);
        $this->station->teamMembers()->attach($active->id, ['newsroom_role' => 'editor']);

        $this->actingAs($this->admin)->post($this->memberUrl('invite', $pending))->assertRedirect();
        Notification::assertSentTo($pending, ResetPassword::class);

        $this->actingAs($this->admin)->post($this->memberUrl('invite', $active))->assertStatus(422);
    }

    public function test_member_routes_404_for_non_members(): void
    {
        $stranger = User::factory()->create();

        $this->actingAs($this->admin)
            ->put($this->memberUrl('update', $stranger), ['access' => 'editor'])
            ->assertNotFound();
    }

    public function test_non_admin_cannot_manage_the_team(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $this->actingAs($user)
            ->post($this->storeUrl(), ['email' => 'someone@example.com', 'access' => 'manager', 'create_account' => true])
            ->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'someone@example.com']);
    }

    public function test_edit_page_lists_the_team(): void
    {
        $manager = User::factory()->create(['role' => UserRole::RadioManager, 'name' => 'Ana Manager']);
        $reporter = User::factory()->unverified()->create(['name' => 'Zed Reporter']);
        $this->station->managers()->attach($manager->id, ['role' => 'manager']);
        $this->station->teamMembers()->attach($reporter->id, ['newsroom_role' => 'author']);

        $this->actingAs($this->admin)
            ->get(route('admin.radio.stations.edit', ['id' => $this->station->id]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('radio/Edit')
                ->has('team', 2)
                ->where('team.0.email', $manager->email)
                ->where('team.0.access', 'manager')
                ->where('team.1.access', 'author')
                ->where('team.1.pending', true)
                ->where('teamAccessLevels', ['manager', 'editor', 'author', 'contributor']));
    }

    public function test_admin_station_editor_keeps_the_lyrics_api_key_so_saving_does_not_wipe_it(): void
    {
        $this->station->update(['settings_json' => ['lyrics_api_key' => 'secret-key-123']]);

        $this->actingAs($this->admin)
            ->get(route('admin.radio.stations.edit', ['id' => $this->station->id]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('radio/Edit')
                ->where('station.data.settings_json.lyrics_api_key', 'secret-key-123'));
    }
}
