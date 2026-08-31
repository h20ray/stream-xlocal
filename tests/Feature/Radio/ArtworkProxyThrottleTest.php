<?php

namespace Tests\Feature\Radio;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArtworkProxyThrottleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The artwork proxy route is rate-limited to 10 req/min per IP. With
     * trustProxies configured, the throttle must bucket by the real client IP
     * (from X-Forwarded-For), not by the load balancer's address — otherwise
     * all users share one bucket and get aggregate 429s.
     */
    public function test_proxy_throttle_is_per_client_ip_via_x_forwarded_for(): void
    {
        Storage::fake('public');
        Http::fake([
            'https://cdn.example.test/a.jpg' => Http::response('image data', 200, ['Content-Type' => 'image/jpeg']),
        ]);

        $payload = ['url' => 'https://cdn.example.test/a.jpg'];

        // The first client exhausts its own 10/min budget → 11th request is 429.
        for ($i = 0; $i < 10; $i++) {
            $this->withHeader('X-Forwarded-For', '203.0.113.10')
                ->postJson('/radio/artwork/proxy', $payload)
                ->assertOk();
        }

        $this->withHeader('X-Forwarded-For', '203.0.113.10')
            ->postJson('/radio/artwork/proxy', $payload)
            ->assertStatus(429);

        // A different client has its own independent bucket.
        $this->withHeader('X-Forwarded-For', '203.0.113.20')
            ->postJson('/radio/artwork/proxy', $payload)
            ->assertOk();
    }
}
