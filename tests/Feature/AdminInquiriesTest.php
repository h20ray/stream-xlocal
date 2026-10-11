<?php

namespace Tests\Feature;

use App\Models\Inquiry;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminInquiriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_inquiries_index(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $contact = Inquiry::factory()->create();
        Inquiry::factory()->proRequest()->create();

        $response = $this->actingAs($admin)->get(route('admin.inquiries.index'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('admin/inquiries/Index')
            ->has('inquiries.data', 2)
            ->where('counts.new', 2));
    }

    public function test_inquiries_index_can_filter_by_type(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        Inquiry::factory()->create();
        Inquiry::factory()->proRequest()->create();

        $response = $this->actingAs($admin)->get(route('admin.inquiries.index', [
            'type' => Inquiry::TYPE_PRO_REQUEST,
        ]));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->has('inquiries.data', 1)
            ->where('inquiries.data.0.type', Inquiry::TYPE_PRO_REQUEST));
    }

    public function test_non_admin_cannot_view_inquiries(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);

        $response = $this->actingAs($user)->get(route('admin.inquiries.index'));

        $response->assertForbidden();
    }

    public function test_admin_can_archive_an_inquiry(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $inquiry = Inquiry::factory()->create();

        $response = $this->actingAs($admin)->patch(route('admin.inquiries.status', [
            'inquiry' => $inquiry->id,
        ]), [
            'status' => Inquiry::STATUS_ARCHIVED,
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('inquiries', [
            'id' => $inquiry->id,
            'status' => Inquiry::STATUS_ARCHIVED,
        ]);
    }

    public function test_status_update_rejects_invalid_status(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $inquiry = Inquiry::factory()->create();

        $response = $this->actingAs($admin)->patch(route('admin.inquiries.status', [
            'inquiry' => $inquiry->id,
        ]), [
            'status' => 'bogus',
        ]);

        $response->assertSessionHasErrors('status');
    }
}
