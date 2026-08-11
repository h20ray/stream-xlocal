<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Modules\Core\Services\MenuRegistry;
use Modules\Radio\Services\Analytics\TopChartService;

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
            'date_format' => 'j F Y',
            'time_format' => 'H:i',
        ];

        try {
            $siteSettings['site_title'] = Setting::get('site_title', config('app.name'));
            $siteSettings['site_icon'] = Setting::get('site_icon');
            $siteSettings['locale'] = Setting::get('site_language', 'en');
            $siteSettings['timezone'] = Setting::get('timezone', 'Asia/Jakarta');
            $siteSettings['date_format'] = Setting::get('date_format', 'j F Y');
            $siteSettings['time_format'] = Setting::get('time_format', 'H:i');
            $siteSettings['theme'] = Setting::get('theme', 'xlocal');
            $siteSettings['base_color'] = Setting::get('base_color', 'xlocal');
            $siteSettings['radius'] = Setting::get('radius', '0.5');
            $siteSettings['lyrics_plugin_enabled'] = Setting::get('lyrics_plugin_enabled', 'false') === 'true';
            $siteSettings['top_chart_enabled'] = TopChartService::isAvailable();
            $siteSettings['reward_plugin_enabled'] = Setting::get('reward_plugin_enabled', 'true') === 'true';
            $siteSettings['seo_default_title'] = Setting::get('radio_seo_default_title', $siteSettings['site_title']);
            $siteSettings['seo_default_description'] = Setting::get('radio_seo_default_description', 'Listen to live radio stations');
            $siteSettings['seo_default_og_image'] = Setting::get('radio_seo_default_og_image', '');
            $siteSettings['seo_meta_keywords'] = Setting::get('radio_seo_meta_keywords', 'radio, streaming, live');
        } catch (\Throwable) {
            // settings table not yet migrated
        }

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            // TEMP DEBUG: exposes the app environment to the frontend so the
            // premium text-effect preview switcher (StationHeroHeader.vue) only
            // renders in local/dev. Remove this + the debug UI before release.
            'appEnv' => app()->environment(),
            'menu' => app(MenuRegistry::class)->getGroups(),
            'auth' => [
                'user' => $request->user(),
                'can' => $request->user() ? [
                    'radio' => [
                        'view' => $request->user()->can('radio.view'),
                        'create' => $request->user()->can('radio.create'),
                        'update' => $request->user()->can('radio.update'),
                        'delete' => $request->user()->can('radio.delete'),
                        'monitor' => $request->user()->can('radio.monitor'),
                    ],
                ] : null,
            ],
            'siteSettings' => $siteSettings,
            'pwa' => [
                'manifestUrl' => route('pwa.manifest'),
                'themeColor' => Setting::get('pwa_theme_color', '#4f46e5'),
                'icon' => Setting::get('pwa_icon') ?: Setting::get('site_icon') ?: asset('apple-touch-icon.png'),
                'title' => Setting::get('pwa_name') ?: Setting::get('site_title', config('app.name', 'Stream xLocal')),
            ],
        ];
    }
}
