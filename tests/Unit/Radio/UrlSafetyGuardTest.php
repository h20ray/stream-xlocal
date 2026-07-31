<?php

namespace Tests\Unit\Radio;

use Modules\Radio\Services\UrlSafetyGuard;
use Tests\TestCase;

class UrlSafetyGuardTest extends TestCase
{
    private UrlSafetyGuard $guard;

    protected function setUp(): void
    {
        parent::setUp();

        // Force the production code path (skip the local/testing allow-all shortcut).
        $this->app->detectEnvironment(fn () => 'production');
        $this->guard = new UrlSafetyGuard;
    }

    public function test_it_rejects_non_http_schemes(): void
    {
        $this->assertFalse($this->guard->isAllowed('ftp://example.com/stream'));
        $this->assertFalse($this->guard->isAllowed('file:///etc/passwd'));
        $this->assertFalse($this->guard->isAllowed('gopher://example.com'));
    }

    public function test_it_rejects_localhost_and_loopback(): void
    {
        $this->assertFalse($this->guard->isAllowed('http://localhost/stream'));
        $this->assertFalse($this->guard->isAllowed('http://127.0.0.1/stream'));
        $this->assertFalse($this->guard->isAllowed('http://127.0.0.2/stream'));
        $this->assertFalse($this->guard->isAllowed('http://[::1]/stream'));
    }

    public function test_it_rejects_decimal_and_ipv6_mapped_loopback(): void
    {
        // http://2130706433/ === 127.0.0.1
        $this->assertFalse($this->guard->isAllowed('http://2130706433/stream'));
        $this->assertFalse($this->guard->isAllowed('http://[::ffff:127.0.0.1]/stream'));
    }

    public function test_it_rejects_private_and_link_local_ranges(): void
    {
        $this->assertFalse($this->guard->isAllowed('http://10.0.0.5/stream'));
        $this->assertFalse($this->guard->isAllowed('http://172.16.4.1/stream'));
        $this->assertFalse($this->guard->isAllowed('http://192.168.1.10/stream'));
        $this->assertFalse($this->guard->isAllowed('http://169.254.169.254/latest/meta-data'));
    }

    public function test_it_allows_public_ip_literals(): void
    {
        $this->assertTrue($this->guard->isAllowed('http://8.8.8.8/stream'));
        $this->assertTrue($this->guard->isAllowed('https://1.1.1.1/listen.mp3'));
    }
}
