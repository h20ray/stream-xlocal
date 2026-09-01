<?php

namespace Tests\Feature\Radio;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Radio\Http\Controllers\Front\StreamProxyController;
use Modules\Radio\Models\RadioStation;
use Tests\TestCase;

class StreamProxyTest extends TestCase
{
    use RefreshDatabase;

    private RadioStation $station;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->station = RadioStation::create([
            'name' => 'PRAMBORS FM',
            'slug' => 'prambors-fm',
            'country' => 'ID',
            'status' => 'active',
            'visibility' => 'public',
            'stream_url' => 'https://stream.tujuhcahaya.com/listen/tujuhcahaya_radio/radio.mp3',
        ]);

        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);
    }

    public function test_token_generation_and_validation(): void
    {
        $token = StreamProxyController::generateToken($this->station->id, 300);

        $this->assertTrue(StreamProxyController::validateToken($this->station->id, $token));
        $this->assertFalse(StreamProxyController::validateToken($this->station->id + 99, $token));
        $this->assertFalse(StreamProxyController::validateToken($this->station->id, 'invalid.token'));
        $this->assertFalse(StreamProxyController::validateToken($this->station->id, null));
    }

    public function test_token_expiration_fails_validation(): void
    {
        $expiredToken = StreamProxyController::generateToken($this->station->id, -10);

        $this->assertFalse(StreamProxyController::validateToken($this->station->id, $expiredToken));
    }

    public function test_stream_url_is_cloaked_in_public_resource(): void
    {
        Setting::set('radio_stream_protection_enabled', 'true');

        $response = $this->get('/radio');
        $response->assertStatus(200);

        $streamUrl = StreamProxyController::getCloakedStreamUrl($this->station);
        $this->assertStringContainsString('/radio/prambors-fm/live-stream?token=', $streamUrl);
        $this->assertStringNotContainsString('stream.tujuhcahaya.com', $streamUrl);

        // Relative URL — must not carry an http:// scheme that breaks HTTPS pages (mixed content).
        $this->assertStringStartsNotWith('http://', $streamUrl);
        $this->assertStringStartsNotWith('https://', $streamUrl);
        $this->assertStringStartsWith('/', $streamUrl);
    }

    public function test_admin_can_access_stream_proxy_route_with_valid_token(): void
    {
        Setting::set('radio_stream_protection_enabled', 'true');
        $this->stubUpstreamStream();
        $token = StreamProxyController::generateToken($this->station->id, 300);

        $response = $this->get("/radio/{$this->station->slug}/live-stream?token={$token}");

        // 200 StreamedResponse status or headers returned
        $response->assertStatus(200);
        $this->assertStringNotContainsString('Invalid or expired stream playback token', $response->getContent() ?: '');
    }

    public function test_stream_proxy_rejects_invalid_token_when_protection_enabled(): void
    {
        Setting::set('radio_stream_protection_enabled', 'true');

        $response = $this->getJson("/radio/{$this->station->slug}/live-stream?token=invalid.token");

        $response->assertStatus(403);
        $response->assertJson(['error' => 'Invalid or expired stream playback token.']);
    }

    public function test_stream_proxy_allows_access_without_token_when_protection_disabled(): void
    {
        Setting::set('radio_stream_protection_enabled', 'false');
        $this->stubUpstreamStream();

        $response = $this->get("/radio/{$this->station->slug}/live-stream");

        $response->assertStatus(200);
    }

    public function test_stream_proxy_returns_direct_stream_url_when_proxy_disabled_on_station(): void
    {
        $this->station->settings_json = ['stream_proxy_enabled' => false];
        $this->station->save();

        $streamUrl = StreamProxyController::getCloakedStreamUrl($this->station);
        $this->assertEquals($this->station->stream_url, $streamUrl);
    }

    public function test_stream_proxy_returns_direct_url_under_built_in_dev_server(): void
    {
        StreamProxyController::$isBuiltInDevServer = true;

        try {
            Setting::set('radio_stream_protection_enabled', 'true');

            $streamUrl = StreamProxyController::getCloakedStreamUrl($this->station);

            $this->assertSame($this->station->stream_url, $streamUrl);
            $this->assertStringNotContainsString('live-stream', $streamUrl);
            $this->assertStringContainsString('stream.tujuhcahaya.com', $streamUrl);
        } finally {
            StreamProxyController::$isBuiltInDevServer = null;
        }
    }

    public function test_stream_proxy_endpoint_redirects_to_upstream_under_built_in_dev_server(): void
    {
        StreamProxyController::$isBuiltInDevServer = true;

        try {
            $response = $this->get("/radio/{$this->station->slug}/live-stream");

            $response->assertRedirect($this->station->stream_url);
        } finally {
            StreamProxyController::$isBuiltInDevServer = null;
        }
    }

    public function test_radiojar_stations_use_the_proxy_like_any_other_provider(): void
    {
        Setting::set('radio_stream_protection_enabled', 'false');

        $this->station->update([
            'provider' => 'radiojar',
            'stream_url' => 'https://stream.radiojar.com/4ywdgup3bnzuv',
        ]);

        $streamUrl = StreamProxyController::getCloakedStreamUrl($this->station);

        $this->assertStringContainsString('/radio/prambors-fm/live-stream', $streamUrl);
        $this->assertStringNotContainsString('radiojar.com', $streamUrl);
    }

    public function test_radiojar_station_update_persists_stream_proxy_enabled_true(): void
    {
        $this->station->update([
            'provider' => 'radiojar',
            'stream_url' => 'https://stream.radiojar.com/4ywdgup3bnzuv',
            'settings_json' => [
                'stream_proxy_enabled' => false,
            ],
        ]);

        $response = $this->actingAs($this->admin)->put(route('admin.radio.stations.update', ['id' => $this->station->id]), [
            'provider' => 'radiojar',
            'name' => $this->station->name,
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://stream.radiojar.com/4ywdgup3bnzuv',
            'settings_json' => [
                'stream_proxy_enabled' => true,
            ],
        ]);

        $response->assertRedirect();

        $this->assertTrue((bool) $this->station->fresh()->settings_json['stream_proxy_enabled']);
    }

    public function test_stream_proxy_endpoint_rejects_when_proxy_disabled_on_station(): void
    {
        $this->station->settings_json = ['stream_proxy_enabled' => false];
        $this->station->save();

        $response = $this->getJson("/radio/{$this->station->slug}/live-stream");

        $response->assertStatus(403);
        $response->assertJson(['error' => 'Stream proxy is disabled for this station.']);
    }

    public function test_stream_proxy_offloads_only_when_nginx_explicitly_signals_accel_location(): void
    {
        Setting::set('radio_stream_offloading_enabled', 'true');
        $token = StreamProxyController::generateToken($this->station->id, 300);
        $uri = "/radio/{$this->station->slug}/live-stream?token={$token}";
        $this->stubUpstreamStream();

        // Standard nginx reverse-proxy headers alone must NOT trigger X-Accel-Redirect:
        // production nginx always sends these, but the internal location may not exist,
        // and emitting the header there would break playback with an nginx 500.
        $response = $this->get($uri, [
            'X-Real-IP' => '1.2.3.4',
            'X-Forwarded-Server' => 'radio.xlocal.id',
        ]);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertFalse($response->headers->has('X-Accel-Redirect'));

        // Only the explicit opt-in header proves `/internal-stream-proxy` exists.
        $response = $this->get($uri, [
            'X-Nginx-Accel' => '1',
        ]);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertTrue($response->headers->has('X-Accel-Redirect'));
        $this->assertStringStartsWith('/internal-stream-proxy?url=', $response->headers->get('X-Accel-Redirect'));
    }

    public function test_stream_proxy_returns_cors_headers(): void
    {
        Setting::set('radio_stream_protection_enabled', 'false');
        $this->stubUpstreamStream();

        $response = $this->get("/radio/{$this->station->slug}/live-stream");

        $response->assertStatus(200);
        $this->assertSame('*', $response->headers->get('Access-Control-Allow-Origin'));
        $this->assertSame('GET, HEAD, OPTIONS', $response->headers->get('Access-Control-Allow-Methods'));
    }

    public function test_stream_proxy_handles_options_preflight(): void
    {
        $response = $this->call('OPTIONS', "/radio/{$this->station->slug}/live-stream");

        $response->assertStatus(204);
        $this->assertSame('*', $response->headers->get('Access-Control-Allow-Origin'));
        $this->assertSame('GET, HEAD, OPTIONS', $response->headers->get('Access-Control-Allow-Methods'));
        $this->assertSame('*', $response->headers->get('Access-Control-Allow-Headers'));
    }

    /**
     * Bind a StreamProxyController partial mock whose openUpstream() returns a
     * short in-memory stream, so the proxied-bytes path is exercised without
     * any real network IO against the live stream origin.
     */
    private function stubUpstreamStream(): void
    {
        $handle = fopen('php://temp', 'r+b');
        $this->assertNotFalse($handle);
        fwrite($handle, 'fake-stream-bytes');
        rewind($handle);

        $mock = $this->getMockBuilder(StreamProxyController::class)
            ->onlyMethods(['openUpstream'])
            ->getMock();

        $mock->method('openUpstream')
            ->willReturn($handle);

        $this->app->instance(StreamProxyController::class, $mock);
    }
}
