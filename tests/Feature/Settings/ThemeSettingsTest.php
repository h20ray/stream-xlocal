<?php

namespace Tests\Feature\Settings;

use App\Models\Setting;
use App\Models\User;
use App\Services\ThemeService;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThemeSettingsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that non-admin users cannot access the theme settings page.
     */
    public function test_non_admin_users_cannot_access_theme_settings()
    {
        $user = User::factory()->create([
            'role' => UserRole::User,
            'email_verified_at' => now(),
        ]);

        $response = $this
            ->actingAs($user)
            ->get(route('admin.settings.theme.edit'));

        $response->assertForbidden();
    }

    /**
     * Test that admin users can view the theme settings page.
     */
    public function test_admin_users_can_view_theme_settings()
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'email_verified_at' => now(),
        ]);

        $response = $this
            ->actingAs($admin)
            ->get(route('admin.settings.theme.edit'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('admin/settings/Theme')
            ->has('themeSettings.theme')
            ->has('themeSettings.base_color')
            ->has('themeSettings.radius')
        );
    }

    /**
     * Test that admin users can update theme settings successfully.
     */
    public function test_admin_users_can_update_theme_settings()
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'email_verified_at' => now(),
        ]);

        $response = $this
            ->actingAs($admin)
            ->post(route('admin.settings.theme.update'), [
                'theme' => 'blue',
                'base_color' => 'slate',
                'radius' => '0.75',
            ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('admin.settings.theme.edit'));

        $this->assertSame('blue', Setting::get('theme'));
        $this->assertSame('slate', Setting::get('base_color'));
        $this->assertSame('0.75', Setting::get('radius'));
    }

    /**
     * Test that inputs are validated correctly.
     */
    public function test_theme_settings_validation()
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'email_verified_at' => now(),
        ]);

        $response = $this
            ->actingAs($admin)
            ->from(route('admin.settings.theme.edit'))
            ->post(route('admin.settings.theme.update'), [
                'theme' => 'invalid-color',
                'base_color' => 'invalid-base',
                'radius' => '9.9',
            ]);

        $response->assertSessionHasErrors(['theme', 'base_color', 'radius']);
        $response->assertRedirect(route('admin.settings.theme.edit'));
    }

    /**
     * Test getThemeCss with null inputs.
     */
    public function test_get_theme_css_with_null_inputs()
    {
        $css = ThemeService::getThemeCss(null, null, null);
        $this->assertStringContainsString(':root', $css);
        $this->assertStringContainsString('--radius: 0.5rem', $css);
    }
}
