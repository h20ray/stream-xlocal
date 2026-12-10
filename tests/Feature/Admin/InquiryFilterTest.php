<?php

namespace Tests\Feature\Admin;

use App\Models\Inquiry;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InquiryFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_admin_can_filter_inquiries_by_station_submission_type(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        Inquiry::create([
            'type' => Inquiry::TYPE_CONTACT,
            'name' => 'Contact Person',
            'email' => 'contact@example.com',
            'message' => 'General question here.',
        ]);

        Inquiry::create([
            'type' => Inquiry::TYPE_STATION_SUBMISSION,
            'name' => 'Radio Owner',
            'email' => 'owner@example.com',
            'station_name' => 'FM Jakarta',
            'stream_url' => 'https://stream.example.com/live',
            'message' => 'Please list our station.',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.inquiries.index', ['type' => Inquiry::TYPE_STATION_SUBMISSION]));

        $response->assertOk();
        $response->assertSee('Radio Owner');
        $response->assertDontSee('Contact Person');
    }
}
