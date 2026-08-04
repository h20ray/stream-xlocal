<?php

namespace Modules\Radio\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RadioIntegrationsController extends Controller
{
    /**
     * Display integrations page.
     */
    public function integrations(): Response
    {
        $providers = [
            'stream' => [
                'azuracast' => [
                    'id' => 'azuracast',
                    'enabled' => filter_var(Setting::get('provider_azuracast_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
                ],
                'icecast' => [
                    'id' => 'icecast',
                    'enabled' => filter_var(Setting::get('provider_icecast_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
                ],
                'shoutcast' => [
                    'id' => 'shoutcast',
                    'enabled' => filter_var(Setting::get('provider_shoutcast_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
                ],
                'revma' => [
                    'id' => 'revma',
                    'enabled' => filter_var(Setting::get('provider_revma_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
                ],
                'radiojar' => [
                    'id' => 'radiojar',
                    'enabled' => filter_var(Setting::get('provider_radiojar_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
                ],
                'manual' => [
                    'id' => 'manual',
                    'enabled' => filter_var(Setting::get('provider_manual_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
                ],
            ],
            'metadata' => [
                'genius' => [
                    'id' => 'genius',
                    'enabled' => filter_var(Setting::get('provider_genius_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
                    'api_token' => Setting::get('genius_api_token', ''),
                ],
                'musixmatch' => [
                    'id' => 'musixmatch',
                    'enabled' => filter_var(Setting::get('provider_musixmatch_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
                    'api_key' => Setting::get('musixmatch_api_key', ''),
                ],
                'chartlyrics' => [
                    'id' => 'chartlyrics',
                    'enabled' => filter_var(Setting::get('provider_chartlyrics_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
                ],
                'xlocal' => [
                    'id' => 'xlocal',
                    'enabled' => filter_var(Setting::get('provider_xlocal_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
                ],
            ],
        ];

        return Inertia::render('radio/Integrations', [
            'providers' => $providers,
        ]);
    }

    /**
     * Update integration settings.
     */
    public function updateIntegrations(Request $request): RedirectResponse
    {
        $request->merge([
            'provider_azuracast_enabled' => $request->boolean('provider_azuracast_enabled'),
            'provider_icecast_enabled' => $request->boolean('provider_icecast_enabled'),
            'provider_shoutcast_enabled' => $request->boolean('provider_shoutcast_enabled'),
            'provider_revma_enabled' => $request->boolean('provider_revma_enabled'),
            'provider_radiojar_enabled' => $request->boolean('provider_radiojar_enabled'),
            'provider_manual_enabled' => $request->boolean('provider_manual_enabled'),
            'provider_genius_enabled' => $request->boolean('provider_genius_enabled'),
            'provider_musixmatch_enabled' => $request->boolean('provider_musixmatch_enabled'),
            'provider_chartlyrics_enabled' => $request->boolean('provider_chartlyrics_enabled'),
            'provider_xlocal_enabled' => $request->boolean('provider_xlocal_enabled'),
        ]);

        $validated = $request->validate([
            'provider_azuracast_enabled' => ['required', 'boolean'],
            'provider_icecast_enabled' => ['required', 'boolean'],
            'provider_shoutcast_enabled' => ['required', 'boolean'],
            'provider_revma_enabled' => ['required', 'boolean'],
            'provider_radiojar_enabled' => ['required', 'boolean'],
            'provider_manual_enabled' => ['required', 'boolean'],
            'provider_genius_enabled' => ['required', 'boolean'],
            'genius_api_token' => ['nullable', 'string', 'max:255'],
            'provider_musixmatch_enabled' => ['required', 'boolean'],
            'musixmatch_api_key' => ['nullable', 'string', 'max:255'],
            'provider_chartlyrics_enabled' => ['required', 'boolean'],
            'provider_xlocal_enabled' => ['required', 'boolean'],
        ]);

        foreach ($validated as $key => $value) {
            if (is_bool($value)) {
                Setting::set($key, $value ? 'true' : 'false');
            } else {
                Setting::set($key, $value ?? '');
            }
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Integration settings updated successfully.'),
        ]);

        return redirect()->back();
    }
}
