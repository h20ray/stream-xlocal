<?php

namespace Tests\Feature;

use App\Models\Inquiry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_page_can_be_rendered(): void
    {
        $response = $this->get(route('contact.show'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page->component('front/Contact'));
    }

    public function test_contact_message_can_be_submitted(): void
    {
        Mail::fake();

        $response = $this->post(route('contact.store'), [
            'name' => 'Jane Visitor',
            'email' => 'jane@example.com',
            'message' => 'I would like to add my radio station to xLocal.',
        ]);

        $response->assertRedirect(route('contact.thanks'));

        $this->assertDatabaseHas('inquiries', [
            'type' => Inquiry::TYPE_CONTACT,
            'name' => 'Jane Visitor',
            'email' => 'jane@example.com',
            'status' => Inquiry::STATUS_NEW,
        ]);
    }

    public function test_contact_validation_errors_are_returned(): void
    {
        $response = $this->from(route('contact.show'))->post(route('contact.store'), [
            'name' => '',
            'email' => 'not-an-email',
            'message' => 'short',
        ]);

        $response->assertRedirect(route('contact.show'));
        $response->assertSessionHasErrors(['name', 'email', 'message']);

        $this->assertDatabaseCount('inquiries', 0);
    }

    public function test_thank_you_page_can_be_rendered(): void
    {
        $response = $this->get(route('contact.thanks'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page->component('front/ContactThanks'));
    }
}
