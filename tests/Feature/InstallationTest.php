<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class InstallationTest extends TestCase
{
    protected string $installedFile;

    protected ?string $envBackup = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->installedFile = storage_path('installed');
        if (File::exists($this->installedFile)) {
            File::delete($this->installedFile);
        }
        if (File::exists(base_path('.env'))) {
            $this->envBackup = File::get(base_path('.env'));
        }
    }

    protected function tearDown(): void
    {
        if (File::exists($this->installedFile)) {
            File::delete($this->installedFile);
        }
        if ($this->envBackup !== null && File::exists(base_path('.env'))) {
            File::put(base_path('.env'), $this->envBackup);
        }
        parent::tearDown();
    }

    public function test_uninstalled_app_redirects_to_install_page()
    {
        $response = $this->get(route('home'));
        $response->assertRedirect(route('install.index'));
    }

    public function test_install_page_is_accessible()
    {
        $response = $this->get(route('install.index'));
        $response->assertStatus(200);
        $response->assertSee('Setup Wizard');
    }

    public function test_test_database_connection_validation()
    {
        $response = $this->postJson(route('install.test-db'), [
            'db_connection' => 'mysql',
            'db_host' => '127.0.0.1',
            'db_port' => 3306,
            'db_database' => '', // empty
            'db_username' => 'root',
        ]);

        $response->assertStatus(422);
    }

    public function test_installer_runs_successfully_and_locks()
    {
        // Mock SQLite database for testing installation
        $tempDb = tempnam(sys_get_temp_dir(), 'test_db_').'.sqlite';
        touch($tempDb);

        $response = $this->postJson(route('install.proceed'), [
            'app_name' => 'Test App',
            'app_url' => 'http://localhost',
            'db_connection' => 'sqlite',
            'db_database' => $tempDb,
            'admin_name' => 'Admin User',
            'admin_email' => 'admin@test.com',
            'admin_password' => 'secret_password_123',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $this->assertFileExists($this->installedFile);

        // Accessing /install when installed redirects to /
        $redirectResponse = $this->get(route('install.index'));
        $redirectResponse->assertRedirect(route('home'));

        if (File::exists($tempDb)) {
            File::delete($tempDb);
        }
    }

    public function test_installer_runs_sequentially_step_by_step()
    {
        $tempDb = tempnam(sys_get_temp_dir(), 'test_db_').'.sqlite';
        touch($tempDb);

        $payload = [
            'app_name' => 'Test App',
            'app_url' => 'http://localhost',
            'db_connection' => 'sqlite',
            'db_database' => $tempDb,
            'admin_name' => 'Admin User',
            'admin_email' => 'admin@test.com',
            'admin_password' => 'secret_password_123',
        ];

        // Step 1: Prepare
        $response1 = $this->postJson(route('install.proceed'), array_merge($payload, ['step' => 'prepare']));
        $response1->assertStatus(200);
        $response1->assertJson(['success' => true]);

        // Step 2: Migrate
        $response2 = $this->postJson(route('install.proceed'), array_merge($payload, ['step' => 'migrate']));
        $response2->assertStatus(200);
        $response2->assertJson(['success' => true]);

        // Step 3: Seed
        $response3 = $this->postJson(route('install.proceed'), array_merge($payload, ['step' => 'seed']));
        $response3->assertStatus(200);
        $response3->assertJson(['success' => true]);

        $this->assertFileExists($this->installedFile);

        if (File::exists($tempDb)) {
            File::delete($tempDb);
        }
    }
}
