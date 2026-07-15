<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $siteSettings = [
            'site_title' => config('app.name'),
            'site_icon' => null,
            'locale' => 'en',
            'timezone' => 'Asia/Jakarta',
        ];

        try {
            $siteSettings['site_title'] = Setting::get('site_title', config('app.name'));
            $siteSettings['site_icon'] = Setting::get('site_icon');
            $siteSettings['locale'] = Setting::get('site_language', 'en');
            $siteSettings['timezone'] = Setting::get('timezone', 'Asia/Jakarta');
        } catch (\Throwable) {
            // settings table not yet migrated
        }

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'siteSettings' => $siteSettings,
        ];
    }
}
