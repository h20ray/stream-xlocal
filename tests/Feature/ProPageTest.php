<?php

namespace Tests\Feature;

use App\Models\Inquiry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_pro_page_can_be_rendered(): void
    {
        $response = $this->get(route('pro.show'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page->component('front/Pro'));
    }

    public function test_pro_request_can_be_submitted(): void
    {
        $response = $this->post(route('pro.request'), [
            'name' => 'Owner Radio',
            'email' => 'owner@station.id',
            'station_name' => 'Radio Suara Kota',
            'message' => 'Interested in premium placement.',
        ]);

        $response->assertRedirect(route('contact.thanks'));

        $this->assertDatabaseHas('inquiries', [
            'type' => Inquiry::TYPE_PRO_REQUEST,
            'name' => 'Owner Radio',
            'email' => 'owner@station.id',
            'station_name' => 'Radio Suara Kota',
            'status' => Inquiry::STATUS_NEW,
        ]);
    }

    public function test_pro_request_requires_station_name(): void
    {
        $response = $this->from(route('pro.show'))->post(route('pro.request'), [
            'name' => 'Owner Radio',
            'email' => 'owner@station.id',
        ]);

        $response->assertRedirect(route('pro.show'));
        $response->assertSessionHasErrors(['station_name']);

        $this->assertDatabaseCount('inquiries', 0);
    }
}
