<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\SeoService;
use Illuminate\Http\Response;

class RobotsController extends Controller
{
    /**
     * Serve the robots.txt directives with an environment-aware sitemap URL.
     */
    public function __invoke(): Response
    {
        $appUrl = SeoService::getAuthoritativeAppUrl();

        $body = implode(PHP_EOL, [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin/',
            'Disallow: /partner/',
            'Disallow: /dashboard',
            'Disallow: /settings/',
            'Disallow: /force-password-change',
            'Disallow: /install',
            'Disallow: /offline',
            'Disallow: /manifest.json',
            'Disallow: /api/radio/',
            '',
            "Sitemap: {$appUrl}/sitemap.xml",
        ]);

        return response($body, 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
