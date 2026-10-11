<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LegalPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_privacy_policy_page_can_be_rendered(): void
    {
        $response = $this->get(route('legal.privacy'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page->component('front/PrivacyPolicy'));
        $this->assertStringContainsString('Privacy Policy - ', (string) $response->getContent());
        $this->assertStringContainsString(
            'collects, uses, and protects your personal data',
            (string) $response->getContent(),
        );
    }

    public function test_privacy_policy_redirect_alias(): void
    {
        $response = $this->get('/privacy-policy');

        $response->assertRedirect('/privacy');
    }

    public function test_terms_of_service_page_can_be_rendered(): void
    {
        $response = $this->get(route('legal.terms'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page->component('front/TermsOfService'));
        $this->assertStringContainsString('Terms and Conditions - ', (string) $response->getContent());
        $this->assertStringContainsString(
            'terms and conditions governing your use',
            (string) $response->getContent(),
        );
    }

    public function test_terms_of_service_redirect_alias(): void
    {
        $response = $this->get('/terms-of-service');

        $response->assertRedirect('/terms');
    }
}
