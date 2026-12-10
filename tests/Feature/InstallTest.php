<?php

namespace Tests\Feature;

use App\Http\Controllers\InstallController;
use App\Http\Middleware\RedirectIfNotInstalled;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use ReflectionMethod;
use Tests\TestCase;

class InstallTest extends TestCase
{
    use RefreshDatabase;

    protected ?string $envBackup = null;

    protected bool $envExisted = false;

    protected function setUp(): void
    {
        parent::setUp();

        if (empty(config('app.key'))) {
            config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        }

        $this->envExisted = File::exists(base_path('.env'));
        if ($this->envExisted) {
            $this->envBackup = File::get(base_path('.env'));
        }
    }

    protected function tearDown(): void
    {
        config(['app.installed' => null]);

        if ($this->envExisted && $this->envBackup !== null) {
            File::put(base_path('.env'), $this->envBackup);
        } elseif (! $this->envExisted && File::exists(base_path('.env'))) {
            File::delete(base_path('.env'));
        }

        if (! File::exists(storage_path('installed'))) {
            touch(storage_path('installed'));
        }

        parent::tearDown();
    }

    public function test_install_routes_are_blocked_when_config_installed_is_true_even_without_lock_file(): void
    {
        File::delete(storage_path('installed'));
        config(['app.installed' => true]);

        $this->assertTrue(RedirectIfNotInstalled::isInstalled());

        $this->get(route('install.index'))->assertRedirect(route('home'));
        $this->postJson(route('install.proceed'), ['step' => 'migrate'])->assertRedirect(route('home'));
        $this->postJson(route('install.test-db'), ['db_connection' => 'sqlite', 'db_database' => ':memory:'])
            ->assertRedirect(route('home'));
    }

    public function test_install_routes_are_blocked_in_production_when_users_exist_even_if_flag_and_lock_missing(): void
    {
        User::factory()->create();
        File::delete(storage_path('installed'));
        config(['app.installed' => false]);

        $this->app->detectEnvironment(fn (): string => 'production');

        $this->assertTrue(RedirectIfNotInstalled::isInstalled());

        $this->get(route('install.index'))->assertRedirect(route('home'));
        $this->postJson(route('install.proceed'), ['step' => 'migrate'])->assertRedirect(route('home'));
    }

    public function test_seed_step_validates_admin_email_and_password(): void
    {
        config(['app.installed' => false]);

        $response = $this->postJson(route('install.proceed'), [
            'step' => 'seed',
            'admin_name' => 'Admin',
            'admin_email' => 'not-an-email',
            'admin_password' => 'short',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['admin_email', 'admin_password']);
    }

    public function test_update_env_strips_carriage_returns_and_newlines(): void
    {
        $controller = new InstallController;
        $method = new ReflectionMethod($controller, 'updateEnv');

        $method->invoke($controller, [
            'APP_NAME' => "xLocal\r\nAPP_DEBUG=true\nINJECTED=1",
        ]);

        $envContents = File::get(base_path('.env'));

        $this->assertStringNotContainsString("\nINJECTED=1", $envContents);
        $this->assertStringContainsString('APP_NAME=xLocalAPP_DEBUG=trueINJECTED=1', $envContents);
    }
}
