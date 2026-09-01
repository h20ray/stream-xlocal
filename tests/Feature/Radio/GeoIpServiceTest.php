<?php

namespace Tests\Feature\Radio;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Modules\Radio\Services\GeoIp\GeoIpService;
use Tests\TestCase;

class GeoIpServiceTest extends TestCase
{
    use RefreshDatabase;

    protected GeoIpService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(GeoIpService::class);
    }

    public function test_is_enabled_respects_setting_and_config(): void
    {
        $this->assertTrue($this->service->isEnabled());

        Setting::set('radio_geoip_enabled', 'false');
        $this->assertFalse($this->service->isEnabled());

        Setting::set('radio_geoip_enabled', 'true');
        $this->assertTrue($this->service->isEnabled());
    }

    public function test_is_public_ip_correctly_identifies_private_and_public_ips(): void
    {
        $this->assertFalse($this->service->isPublicIp('127.0.0.1'));
        $this->assertFalse($this->service->isPublicIp('192.168.1.1'));
        $this->assertFalse($this->service->isPublicIp('10.0.0.1'));
        $this->assertFalse($this->service->isPublicIp('::1'));

        $this->assertTrue($this->service->isPublicIp('114.122.14.88'));
        $this->assertTrue($this->service->isPublicIp('8.8.8.8'));
    }

    public function test_resolves_cloudflare_headers_with_precedence(): void
    {
        $request = Request::create('/', 'GET', [], [], [], [
            'REMOTE_ADDR' => '114.122.14.88',
            'HTTP_CF_IPCOUNTRY' => 'ID',
            'HTTP_CF_IPCITY' => 'Bandung',
            'HTTP_CF_REGION' => 'Jawa Barat',
            'HTTP_CF_REGION_CODE' => 'JB',
            'HTTP_CF_POSTAL_CODE' => '40115',
            'HTTP_CF_IPLATITUDE' => '-6.9175',
            'HTTP_CF_IPLONGITUDE' => '107.6191',
            'HTTP_CF_TIMEZONE' => 'Asia/Jakarta',
        ]);

        $result = $this->service->locate('114.122.14.88', $request);

        $this->assertNotNull($result);
        $this->assertEquals('114.122.14.88', $result->ip);
        $this->assertEquals('Bandung', $result->cityName);
        $this->assertEquals('ID', $result->countryCode);
        $this->assertEquals('Jawa Barat', $result->regionName);
        $this->assertEquals('cloudflare', $result->source);
        $this->assertEquals(-6.9175, $result->latitude);
    }

    public function test_resolves_public_ip_via_maxmind_database_when_available(): void
    {
        if (! $this->service->isDatabaseAvailable()) {
            $this->markTestSkipped('GeoLite2-City database file not present.');
        }

        $result = $this->service->locate('114.122.14.88');

        $this->assertNotNull($result);
        $this->assertEquals('ID', $result->countryCode);
        $this->assertEquals('Indonesia', $result->countryName);
        $this->assertEquals('Medan', $result->cityName);
        $this->assertEquals('maxmind', $result->source);
    }

    public function test_get_database_info_returns_expected_metadata(): void
    {
        $info = $this->service->getDatabaseInfo();

        $this->assertIsArray($info);
        $this->assertArrayHasKey('exists', $info);
        $this->assertArrayHasKey('path', $info);
        $this->assertArrayHasKey('size_bytes', $info);
        $this->assertArrayHasKey('size_formatted', $info);
        $this->assertArrayHasKey('enabled', $info);
    }

    public function test_test_lookup_returns_structured_diagnostic_response(): void
    {
        $res = $this->service->testLookup('180.252.164.1');

        $this->assertIsArray($res);
        $this->assertEquals('180.252.164.1', $res['ip']);
        $this->assertTrue($res['is_public']);

        if ($this->service->isDatabaseAvailable()) {
            $this->assertTrue($res['success']);
            $this->assertIsArray($res['location']);
            $this->assertEquals('ID', $res['location']['country_code']);
        }
    }
}
