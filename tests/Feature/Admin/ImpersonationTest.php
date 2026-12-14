<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Services\Impersonation;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ImpersonationTest extends TestCase
{
    use RefreshDatabase;

    private function superAdmin(): User
    {
        return User::factory()->create(['role' => UserRole::SuperAdmin, 'name' => 'Root Admin']);
    }

    private function impersonate(User $admin, User $target): void
    {
        $this->actingAs($admin)
            ->post(route('admin.users.impersonate', $target))
            ->assertRedirect(route('dashboard'));
    }

    public function test_super_admin_can_log_in_as_a_user_and_come_back(): void
    {
        $admin = $this->superAdmin();
        $user = User::factory()->create(['role' => UserRole::RadioManager]);

        $this->impersonate($admin, $user);

        $this->assertAuthenticatedAs($user);
        $this->assertSame($admin->id, session(Impersonation::SESSION_KEY));

        $this->delete(route('impersonation.destroy'))
            ->assertRedirect(route('admin.users.index'));

        $this->assertAuthenticatedAs($admin);
        $this->assertFalse(session()->has(Impersonation::SESSION_KEY));
    }

    /**
     * @return array<string, array{0: UserRole}>
     */
    public static function nonSuperAdminRoles(): array
    {
        return [
            'admin' => [UserRole::Admin],
            'editor' => [UserRole::Editor],
            'radio manager' => [UserRole::RadioManager],
            'user' => [UserRole::User],
        ];
    }

    #[DataProvider('nonSuperAdminRoles')]
    public function test_only_super_admins_can_impersonate(UserRole $role): void
    {
        $actor = User::factory()->create(['role' => $role]);
        $target = User::factory()->create();

        $this->actingAs($actor)
            ->post(route('admin.users.impersonate', $target))
            ->assertForbidden();

        $this->assertAuthenticatedAs($actor);
    }

    public function test_super_admins_and_self_cannot_be_impersonated(): void
    {
        $admin = $this->superAdmin();
        $otherSuperAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);

        $this->actingAs($admin)->post(route('admin.users.impersonate', $otherSuperAdmin))->assertForbidden();
        $this->actingAs($admin)->post(route('admin.users.impersonate', $admin))->assertForbidden();

        $this->assertAuthenticatedAs($admin);
    }

    public function test_security_actions_are_blocked_while_impersonating(): void
    {
        $user = User::factory()->create();
        $this->impersonate($this->superAdmin(), $user);

        $this->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => 'Another-Pass-123!',
            'password_confirmation' => 'Another-Pass-123!',
        ])->assertForbidden();
        $this->patch(route('profile.update'), ['name' => 'X', 'email' => 'x@example.com'])->assertForbidden();
        $this->delete(route('profile.destroy'))->assertForbidden();
        $this->get(route('security.edit'))->assertForbidden();
        $this->post(route('two-factor.enable'))->assertForbidden();

        $this->assertSame($user->email, $user->fresh()->email);
    }

    public function test_users_who_must_change_their_password_are_not_forced_while_impersonated(): void
    {
        $user = User::factory()->create(['role' => UserRole::Editor, 'password_changed_at' => null]);
        $this->impersonate($this->superAdmin(), $user);

        $this->get(route('dashboard'))->assertOk();
    }

    public function test_pages_share_the_impersonator_and_users_list_flags_targets(): void
    {
        $admin = $this->superAdmin();
        $user = User::factory()->create(['name' => 'Alice Editor', 'role' => UserRole::Editor]);

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['sort_by' => 'name', 'sort_order' => 'asc']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.impersonator', null)
                ->where('users.data.0.id', $user->id)
                ->where('users.data.0.can_impersonate', true)
                ->where('users.data.1.id', $admin->id)
                ->where('users.data.1.can_impersonate', false));

        $this->impersonate($admin, $user);

        $this->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where('auth.impersonator', 'Root Admin'));
    }

    public function test_leaving_signs_out_when_the_impersonator_lost_super_admin(): void
    {
        $admin = $this->superAdmin();
        $user = User::factory()->create();
        $this->impersonate($admin, $user);

        $admin->forceFill(['role' => UserRole::Admin])->save();

        $this->delete(route('impersonation.destroy'))->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
