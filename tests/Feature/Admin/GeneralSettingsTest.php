<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GeneralSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_general_settings_page(): void
    {
        $user = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this
            ->actingAs($user)
            ->get(route('admin.settings.general.edit'));

        $response->assertOk();
    }

    public function test_non_admin_cannot_view_general_settings_page(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $response = $this
            ->actingAs($user)
            ->get(route('admin.settings.general.edit'));

        $response->assertForbidden();
    }

    public function test_editor_cannot_view_general_settings_page(): void
    {
        $user = User::factory()->create(['role' => UserRole::Editor]);

        $response = $this
            ->actingAs($user)
            ->get(route('admin.settings.general.edit'));

        $response->assertForbidden();
    }

    public function test_guest_cannot_view_general_settings_page(): void
    {
        $response = $this->get(route('admin.settings.general.edit'));

        $response->assertRedirect(route('login'));
    }

    public function test_admin_can_update_general_settings(): void
    {
        $user = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this
            ->actingAs($user)
            ->post(route('admin.settings.general.update'), [
                'site_title' => 'My Custom Site',
                'tagline' => 'Best site ever',
                'new_user_default_role' => UserRole::User->value,
                'site_language' => 'id',
                'timezone' => 'Asia/Makassar',
                'date_format' => 'd/m/Y',
                'time_format' => 'g:i A',
                'week_starts_on' => 'Sunday',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.settings.general.edit'));

        $this->assertDatabaseHas('settings', ['key' => 'site_title', 'value' => 'My Custom Site']);
        $this->assertDatabaseHas('settings', ['key' => 'tagline', 'value' => 'Best site ever']);
        $this->assertDatabaseHas('settings', ['key' => 'new_user_default_role', 'value' => 'user']);
        $this->assertDatabaseHas('settings', ['key' => 'site_language', 'value' => 'id']);
        $this->assertDatabaseHas('settings', ['key' => 'timezone', 'value' => 'Asia/Makassar']);
        $this->assertDatabaseHas('settings', ['key' => 'date_format', 'value' => 'd/m/Y']);
        $this->assertDatabaseHas('settings', ['key' => 'time_format', 'value' => 'g:i A']);
        $this->assertDatabaseHas('settings', ['key' => 'week_starts_on', 'value' => 'Sunday']);
    }

    public function test_settings_update_requires_site_title(): void
    {
        $user = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this
            ->actingAs($user)
            ->post(route('admin.settings.general.update'), [
                'new_user_default_role' => UserRole::User->value,
                'site_language' => 'en',
                'timezone' => 'Asia/Jakarta',
                'date_format' => 'H:i',
                'time_format' => 'H:i',
                'week_starts_on' => 'Monday',
            ]);

        $response->assertSessionHasErrors('site_title');
    }

    public function test_non_admin_cannot_update_general_settings(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $response = $this
            ->actingAs($user)
            ->post(route('admin.settings.general.update'), [
                'site_title' => 'Hacked',
                'new_user_default_role' => UserRole::User->value,
                'site_language' => 'en',
                'timezone' => 'Asia/Jakarta',
                'date_format' => 'H:i',
                'time_format' => 'H:i',
                'week_starts_on' => 'Monday',
            ]);

        $response->assertForbidden();
    }

    public function test_settings_redirect_to_general(): void
    {
        $user = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this
            ->actingAs($user)
            ->get('/admin/settings');

        $response->assertRedirect(route('admin.settings.general.edit'));
    }

    public function test_square_favicon_is_accepted(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this
            ->actingAs($user)
            ->post(route('admin.settings.general.update'), [
                'site_title' => 'Test',
                'new_user_default_role' => UserRole::User->value,
                'site_language' => 'en',
                'timezone' => 'Asia/Jakarta',
                'date_format' => 'H:i',
                'time_format' => 'H:i',
                'week_starts_on' => 'Monday',
                'site_icon' => UploadedFile::fake()->image('icon.png', 64, 64),
            ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('settings', ['key' => 'site_icon']);
    }

    public function test_favicon_must_be_square(): void
    {
        $user = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this
            ->actingAs($user)
            ->post(route('admin.settings.general.update'), [
                'site_title' => 'Test',
                'new_user_default_role' => UserRole::User->value,
                'site_language' => 'en',
                'timezone' => 'Asia/Jakarta',
                'date_format' => 'H:i',
                'time_format' => 'H:i',
                'week_starts_on' => 'Monday',
                'site_icon' => UploadedFile::fake()->image('icon.jpg', 100, 50),
            ]);

        $response->assertSessionHasErrors('site_icon');
    }

    public function test_favicon_must_have_minimum_dimensions(): void
    {
        $user = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this
            ->actingAs($user)
            ->post(route('admin.settings.general.update'), [
                'site_title' => 'Test',
                'new_user_default_role' => UserRole::User->value,
                'site_language' => 'en',
                'timezone' => 'Asia/Jakarta',
                'date_format' => 'H:i',
                'time_format' => 'H:i',
                'week_starts_on' => 'Monday',
                'site_icon' => UploadedFile::fake()->image('icon.png', 16, 16),
            ]);

        $response->assertSessionHasErrors('site_icon');
    }

    public function test_favicon_rejects_non_image(): void
    {
        $user = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this
            ->actingAs($user)
            ->post(route('admin.settings.general.update'), [
                'site_title' => 'Test',
                'new_user_default_role' => UserRole::User->value,
                'site_language' => 'en',
                'timezone' => 'Asia/Jakarta',
                'date_format' => 'H:i',
                'time_format' => 'H:i',
                'week_starts_on' => 'Monday',
                'site_icon' => UploadedFile::fake()->create('not-image.txt', 100),
            ]);

        $response->assertSessionHasErrors('site_icon');
    }

    public function test_favicon_rejects_oversized_file(): void
    {
        $user = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this
            ->actingAs($user)
            ->post(route('admin.settings.general.update'), [
                'site_title' => 'Test',
                'new_user_default_role' => UserRole::User->value,
                'site_language' => 'en',
                'timezone' => 'Asia/Jakarta',
                'date_format' => 'H:i',
                'time_format' => 'H:i',
                'week_starts_on' => 'Monday',
                'site_icon' => UploadedFile::fake()->create('big.png', 3000),
            ]);

        $response->assertSessionHasErrors('site_icon');
    }

    public function test_non_super_admin_cannot_set_privileged_default_role(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        foreach ([UserRole::Admin->value, UserRole::SuperAdmin->value] as $role) {
            $response = $this
                ->actingAs($admin)
                ->post(route('admin.settings.general.update'), [
                    'site_title' => 'Test',
                    'new_user_default_role' => $role,
                    'site_language' => 'en',
                    'timezone' => 'Asia/Jakarta',
                    'date_format' => 'H:i',
                    'time_format' => 'H:i',
                    'week_starts_on' => 'Monday',
                ]);

            $response->assertSessionHasErrors('new_user_default_role');
        }
    }

    public function test_super_admin_cannot_set_super_admin_as_default_role(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);

        $response = $this
            ->actingAs($superAdmin)
            ->post(route('admin.settings.general.update'), [
                'site_title' => 'Test',
                'new_user_default_role' => UserRole::SuperAdmin->value,
                'site_language' => 'en',
                'timezone' => 'Asia/Jakarta',
                'date_format' => 'H:i',
                'time_format' => 'H:i',
                'week_starts_on' => 'Monday',
            ]);

        $response->assertSessionHasErrors('new_user_default_role');
    }

    public function test_multipart_string_boolean_remove_site_icon_is_accepted(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this
            ->actingAs($admin)
            ->post(route('admin.settings.general.update'), [
                'site_title' => 'Test',
                'new_user_default_role' => UserRole::User->value,
                'site_language' => 'en',
                'timezone' => 'Asia/Jakarta',
                'date_format' => 'H:i',
                'time_format' => 'H:i',
                'week_starts_on' => 'Monday',
                'remove_site_icon' => 'false',
            ]);

        $response->assertSessionHasNoErrors();
    }
}
