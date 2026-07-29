<?php

namespace Tests\Feature\Radio;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontRoutingTest extends TestCase
{
    use RefreshDatabase;

    public function test_discover_route_returns_200(): void
    {
        $response = $this->get('/discover');
        $response->assertOk();
    }

    public function test_radio_route_returns_200(): void
    {
        $response = $this->get('/radio');
        $response->assertOk();
    }

    public function test_stations_route_returns_200(): void
    {
        $response = $this->get('/stations');
        $response->assertOk();
    }

    public function test_radio_discover_route_returns_200(): void
    {
        $response = $this->get('/radio/discover');
        $response->assertOk();
    }
}
