<?php

namespace Tests\Feature;

use Tests\TestCase;

class MaintenanceModeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // The custom 503 view (resources/views/errors/503.blade.php) is only
        // resolved when APP_DEBUG is false. In the test environment APP_DEBUG
        // is inherited from .env (true), which would render the Whoops debug
        // page instead of our view, so force it off for this class.
        config(['app.debug' => false]);
    }

    protected function tearDown(): void
    {
        // Always deactivate even if an assertion threw so the next test in this
        // class starts with maintenance mode off. The test environment uses the
        // in-memory "array" driver (phpunit.xml), so there is no shared on-disk
        // down file to leak into other parallel test processes.
        if (app()->maintenanceMode()->active()) {
            app()->maintenanceMode()->deactivate();
        }

        parent::tearDown();
    }

    public function test_maintenance_page_renders_custom_view(): void
    {
        // Activate maintenance mode with no prerendered template. Laravel's
        // maintenance-mode.stub returns early when template is unset, so the
        // framework boots fully and PreventRequestsDuringMaintenance throws a
        // 503 HttpException, which the exception handler renders via the
        // errors::503 view — matching production exactly.
        app()->maintenanceMode()->activate([
            'retry' => 60,
            'secret' => 'maintenance-secret',
            'except' => [],
            'template' => null,
        ]);

        $response = $this->get('/');

        $response->assertStatus(503);
        $response->assertSee('<div id="maintenance"', false);
        $response->assertSee('data-title="'.$this->app->config->get('app.name').'"', false);

        app()->maintenanceMode()->deactivate();
    }

    public function test_up_health_check_is_accessible_during_maintenance(): void
    {
        app()->maintenanceMode()->activate([
            'retry' => 60,
            'secret' => 'maintenance-secret',
            'except' => [],
            'template' => null,
        ]);

        // The /up health route registered in bootstrap/app.php must remain
        // reachable so load balancers and uptime monitors stay green.
        $response = $this->get('/up');

        $response->assertOk();

        app()->maintenanceMode()->deactivate();
    }

    public function test_secret_bypass_returns_bypass_cookie(): void
    {
        app()->maintenanceMode()->activate([
            'retry' => 60,
            'secret' => 'maintenance-secret',
            'except' => [],
            'template' => null,
        ]);

        $response = $this->get('/maintenance-secret');

        $response->assertRedirect('/');
        $response->assertCookie('laravel_maintenance');

        app()->maintenanceMode()->deactivate();
    }
}
