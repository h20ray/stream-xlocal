<?php

namespace Tests\Feature\Radio;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Modules\Radio\Jobs\UpdateGeoIpDatabaseJob;
use Tests\TestCase;

class GeoIpAdminTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->regularUser = User::factory()->create([
            'role' => 'user',
        ]);
    }

    public function test_guest_and_regular_user_cannot_access_geoip_admin_endpoints(): void
    {
        $this->getJson(route('admin.radio.geoip.status'))->assertUnauthorized();
        $this->postJson(route('admin.radio.geoip.test'))->assertUnauthorized();
        $this->postJson(route('admin.radio.geoip.download'))->assertUnauthorized();

        $this->actingAs($this->regularUser)->getJson(route('admin.radio.geoip.status'))->assertForbidden();
        $this->actingAs($this->regularUser)->postJson(route('admin.radio.geoip.test'))->assertForbidden();
        $this->actingAs($this->regularUser)->postJson(route('admin.radio.geoip.download'))->assertForbidden();
    }

    public function test_admin_can_check_geoip_status(): void
    {
        $response = $this->actingAs($this->admin)->getJson(route('admin.radio.geoip.status'));

        $response->assertOk()
            ->assertJsonStructure([
                'database' => [
                    'exists',
                    'path',
                    'size_bytes',
                    'size_formatted',
                    'last_modified',
                    'license_key_configured',
                    'enabled',
                ],
                'last_updated',
            ]);
    }

    public function test_admin_can_test_ip_lookup(): void
    {
        $response = $this->actingAs($this->admin)->postJson(route('admin.radio.geoip.test'), [
            'ip' => '114.122.14.88',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'ip',
                'is_public',
                'success',
            ]);
    }

    public function test_admin_test_lookup_rejects_private_ip(): void
    {
        $response = $this->actingAs($this->admin)->postJson(route('admin.radio.geoip.test'), [
            'ip' => '10.0.0.5',
        ]);

        $response->assertOk()
            ->assertJson([
                'ip' => '10.0.0.5',
                'is_public' => false,
                'success' => false,
            ]);
    }

    public function test_admin_download_dispatches_background_job_and_sets_flag(): void
    {
        Queue::fake();

        $response = $this->actingAs($this->admin)->postJson(route('admin.radio.geoip.download'), [
            'license_key' => 'TEST_LICENSE_KEY_123',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'downloading' => true,
            ]);

        $this->assertEquals('true', Setting::get('geoip_downloading'));
        $this->assertEquals('TEST_LICENSE_KEY_123', Setting::get('maxmind_license_key'));

        Queue::assertPushed(UpdateGeoIpDatabaseJob::class, function ($job) {
            return $job->licenseKey === 'TEST_LICENSE_KEY_123';
        });
    }

    public function test_admin_download_rejects_second_concurrent_download(): void
    {
        Queue::fake();

        Setting::set('geoip_downloading', 'true');
        Setting::set('geoip_download_started_at', now()->toIso8601String());

        $response = $this->actingAs($this->admin)->postJson(route('admin.radio.geoip.download'));

        $response->assertStatus(409)
            ->assertJson([
                'success' => false,
                'downloading' => true,
            ]);

        Queue::assertNotPushed(UpdateGeoIpDatabaseJob::class);
    }

    public function test_admin_download_auto_heals_stale_downloading_flag_older_than_10_minutes(): void
    {
        Queue::fake();

        Setting::set('geoip_downloading', 'true');
        Setting::set('geoip_download_started_at', now()->subMinutes(15)->toIso8601String());

        $response = $this->actingAs($this->admin)->postJson(route('admin.radio.geoip.download'), [
            'license_key' => 'RECOVERED_KEY_456',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'downloading' => true,
            ]);

        Queue::assertPushed(UpdateGeoIpDatabaseJob::class, function ($job) {
            return $job->licenseKey === 'RECOVERED_KEY_456';
        });
    }

    public function test_status_does_not_clear_a_stuck_download_flag(): void
    {
        Queue::fake();

        Setting::set('geoip_downloading', 'true');
        Setting::set('geoip_download_started_at', now()->subMinutes(30)->toIso8601String());

        // Reading status is a pure GET; it must not mutate a stale lock.
        $this->actingAs($this->admin)->getJson(route('admin.radio.geoip.status'))->assertOk();

        $this->assertSame('true', Setting::get('geoip_downloading'));
        $this->assertNotNull(Setting::get('geoip_download_started_at'));

        // The next explicit download attempt is the only place that clears/heals.
        $response = $this->actingAs($this->admin)->postJson(route('admin.radio.geoip.download'), [
            'license_key' => 'RECOVERED_KEY_456',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'downloading' => true,
            ]);

        Queue::assertPushed(UpdateGeoIpDatabaseJob::class);
    }

    public function test_admin_download_auto_heals_legacy_stuck_flag_without_start_timestamp(): void
    {
        Queue::fake();

        Setting::set('geoip_downloading', 'true');
        Setting::set('geoip_download_started_at', null);

        $response = $this->actingAs($this->admin)->postJson(route('admin.radio.geoip.download'), [
            'license_key' => 'LEGACY_HEALED_KEY_789',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'downloading' => true,
            ]);

        Queue::assertPushed(UpdateGeoIpDatabaseJob::class);
    }

    public function test_admin_can_save_maxmind_license_key_via_settings(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.radio.settings.update'), [
            'radio_cache_ttl' => 10,
            'radio_health_interval' => 60,
            'radio_metadata_interval' => 5,
            'radio_request_timeout' => 5,
            'radio_retry_count' => 3,
            'radio_geoip_enabled' => true,
            'maxmind_license_key' => 'TEST_LICENSE_KEY_123',
        ]);

        $response->assertRedirect();
        $this->assertEquals('TEST_LICENSE_KEY_123', Setting::get('maxmind_license_key'));
        $this->assertEquals('true', Setting::get('radio_geoip_enabled'));
    }
}
