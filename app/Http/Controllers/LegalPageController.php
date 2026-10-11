<?php

namespace App\Http\Controllers;

use App\Services\SeoService;
use Inertia\Inertia;
use Inertia\Response;

class LegalPageController extends Controller
{
    public function privacy(): Response
    {
        SeoService::forStaticPage(
            'Privacy Policy',
            'Learn how xLocal collects, uses, and protects your personal data across our radio streaming platform, including Google OAuth data handling and your deletion rights.',
            'privacy',
        );

        return Inertia::render('front/PrivacyPolicy');
    }

    public function terms(): Response
    {
        SeoService::forStaticPage(
            'Terms and Conditions',
            'Read the terms and conditions governing your use of the xLocal radio streaming platform, including account rules, content licensing, and acceptable use.',
            'terms',
        );

        return Inertia::render('front/TermsOfService');
    }
}
