<?php

namespace Tests\Feature\Reward;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class XLocalRewardCsrfMetaTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_view_renders_csrf_token_meta_for_listening_api(): void
    {
        // The frontend listening-session composable reads the CSRF token from
        // `<meta name="csrf-token">` and sends it as `X-CSRF-TOKEN`. Without
        // the meta tag every reward API call fails with a 419 and heartbeats
        // never accrue listening time.
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('meta name="csrf-token"', false);
    }
}
