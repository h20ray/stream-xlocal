<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use App\Services\Impersonation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Middleware;
use Modules\Core\Services\MenuRegistry;
use Modules\Profile\Services\XLocalProfileAggregatorService;
use Modules\Radio\Http\Controllers\Partner\PartnerDashboardController;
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
        $user = $request->user();

        $siteSettings = [
            'site_title' => config('app.name'),
            'site_icon' => null,
            'locale' => 'en',
            'timezone' => 'Asia/Jakarta',
            'date_format' => 'j F Y',
            'time_format' => 'H:i',
        ];

        $pwaThemeColor = '#4f46e5';
        $pwaIcon = asset('apple-touch-icon.png');
        $pwaTitle = config('app.name', 'Stream xLocal');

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
            $siteSettings['ptcg_plugin_enabled'] = Setting::get('ptcg_plugin_enabled', 'true') === 'true';
            $siteSettings['seo_default_title'] = Setting::get('radio_seo_default_title', $siteSettings['site_title']);
            $siteSettings['seo_default_description'] = Setting::get('radio_seo_default_description', 'Listen to live radio stations');
            $siteSettings['seo_default_og_image'] = Setting::get('radio_seo_default_og_image', '');
            $siteSettings['seo_meta_keywords'] = Setting::get('radio_seo_meta_keywords', 'radio, streaming, live');
            $siteSettings['radio_cs_whatsapp_number'] = Setting::get('radio_cs_whatsapp_number', config('radio.customer_support.whatsapp_number'));

            $pwaThemeColor = Setting::get('pwa_theme_color', '#4f46e5');
            $pwaIcon = Setting::get('pwa_icon') ?: $siteSettings['site_icon'] ?: asset('apple-touch-icon.png');
            $pwaTitle = Setting::get('pwa_name') ?: $siteSettings['site_title'] ?: config('app.name', 'Stream xLocal');
        } catch (\Throwable) {
            // settings table not yet migrated
        }

        // Lightweight identity summary shared across the app shell (sidebar,
        // header, user menu). Returns null until a profile row exists; the row
        // is created lazily on first profile access or identity edit.
        $profileSummary = null;
        if ($user) {
            try {
                $profileSummary = app(XLocalProfileAggregatorService::class)->summary($user);
            } catch (\Throwable $e) {
                Log::warning('Unable to build profile summary', [
                    'user' => $user->getAuthIdentifier(),
                    'error' => $e->getMessage(),
                ]);
                $profileSummary = null;
            }
        }

        $partnerStations = [];
        $activePartnerStationId = null;
        if ($user && $user->isRadioManager()) {
            $partnerStations = $user->partnerStations()
                ->map(fn ($station): array => [
                    'id' => $station->id,
                    'name' => $station->name,
                    'logo_url' => $station->logo_url,
                ])
                ->values()
                ->all();

            if ($partnerStations !== []) {
                // The station partner pages act on, independent of any `station`
                // page prop (newsroom pages pass their own newsroom station).
                $preferredId = $request->session()->get(PartnerDashboardController::ACTIVE_STATION_SESSION_KEY);
                $activePartnerStationId = $user->partnerStation(is_numeric($preferredId) ? (int) $preferredId : null)?->id;
            }
        }

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'menu' => app(MenuRegistry::class)->getGroups(),
            'partnerStations' => $partnerStations,
            'activePartnerStationId' => $activePartnerStationId,
            'auth' => [
                'user' => $user,
                'impersonator' => $this->impersonatorName($request),
                'profile' => $profileSummary,
                'can' => $user ? [
                    'radio' => [
                        'view' => $user->can('radio.view'),
                        'create' => $user->can('radio.create'),
                        'update' => $user->can('radio.update'),
                        'delete' => $user->can('radio.delete'),
                        'monitor' => $user->can('radio.monitor'),
                        // Authoritative server gate for analytics re-categorization,
                        // shared so the client UI can mirror it without duplicating roles.
                        'manage' => $user->can('radio.manage'),
                    ],
                    // Mirrors the partner routes: radio-manager middleware plus
                    // an owned or managed station (PartnerDashboardController).
                    'partner' => $user->isRadioManager() && $partnerStations !== [],
                    'reward' => [
                        // Authoritative server gates for the Reward module, shared so
                        // the client can mirror them without duplicating role lists.
                        'view' => $user->can('reward.view'),
                        'manage' => $user->can('reward.manage'),
                    ],
                ] : null,
            ],
            'siteSettings' => $siteSettings,
            'pwa' => [
                'manifestUrl' => route('pwa.manifest'),
                'themeColor' => $pwaThemeColor,
                'icon' => $pwaIcon,
                'title' => $pwaTitle,
            ],
        ];
    }

    /**
     * Name of the super admin signed in as the current user, if any.
     */
    private function impersonatorName(Request $request): ?string
    {
        if (! $request->hasSession() || ! $request->user()) {
            return null;
        }

        $impersonation = app(Impersonation::class);

        return $impersonation->isImpersonating($request)
            ? $impersonation->impersonator($request)?->name
            : null;
    }
}
