<?php

namespace Modules\Radio\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Radio\Services\GeoIp\GeoIpService;

class XLocalSettingsController extends Controller
{
    /**
     * Display Radio Settings.
     */
    public function settings(GeoIpService $geoIpService): Response
    {
        return Inertia::render('radio/Settings', [
            'settings' => [
                'radio_cache_ttl' => (int) Setting::get('radio_cache_ttl', config('radio.cache_ttl')),
                'radio_health_interval' => (int) Setting::get('radio_health_interval', config('radio.health_interval')),
                'radio_metadata_interval' => (int) Setting::get('radio_metadata_interval', config('radio.metadata_interval')),
                'radio_request_timeout' => (int) Setting::get('radio_request_timeout', config('radio.request_timeout')),
                'radio_retry_count' => (int) Setting::get('radio_retry_count', config('radio.retry_count')),
                'radio_stream_protection_enabled' => filter_var(Setting::get('radio_stream_protection_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
                'radio_stream_offloading_enabled' => filter_var(Setting::get('radio_stream_offloading_enabled', 'false'), FILTER_VALIDATE_BOOLEAN),
                'radio_geoip_enabled' => filter_var(Setting::get('radio_geoip_enabled', (string) config('radio.geoip.enabled', 'true')), FILTER_VALIDATE_BOOLEAN),
                'radio_seo_default_title' => Setting::get('radio_seo_default_title', 'Radio Platform'),
                'radio_seo_default_description' => Setting::get('radio_seo_default_description', 'Listen to live radio stations'),
                'radio_seo_default_og_image' => Setting::get('radio_seo_default_og_image', ''),
                'radio_seo_meta_keywords' => Setting::get('radio_seo_meta_keywords', 'radio, streaming, live'),
                'radio_cs_whatsapp_number' => Setting::get('radio_cs_whatsapp_number', config('radio.customer_support.whatsapp_number')),
                'genius_api_token' => Setting::get('genius_api_token', ''),
                'maxmind_license_key' => Setting::get('maxmind_license_key', config('radio.geoip.license_key', '')),
                'geoip_database' => $geoIpService->getDatabaseInfo(),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        return $this->updateSettings($request);
    }

    /**
     * Update Settings.
     */
    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'radio_cache_ttl' => ['required', 'integer', 'min:1'],
            'radio_health_interval' => ['required', 'integer', 'min:5'],
            'radio_metadata_interval' => ['required', 'integer', 'min:1'],
            'radio_request_timeout' => ['required', 'integer', 'min:1'],
            'radio_retry_count' => ['required', 'integer', 'min:0'],
            'radio_stream_protection_enabled' => ['nullable', 'boolean'],
            'radio_stream_offloading_enabled' => ['nullable', 'boolean'],
            'radio_geoip_enabled' => ['nullable', 'boolean'],
            'radio_seo_default_title' => ['nullable', 'string', 'max:255'],
            'radio_seo_default_description' => ['nullable', 'string', 'max:500'],
            'radio_seo_default_og_image' => ['nullable', 'string', 'max:2048'],
            'radio_seo_meta_keywords' => ['nullable', 'string', 'max:500'],
            'radio_cs_whatsapp_number' => ['nullable', 'string', 'max:50'],
            'genius_api_token' => ['nullable', 'string', 'max:255'],
            'maxmind_license_key' => ['nullable', 'string', 'max:255'],
        ]);

        foreach ($validated as $key => $value) {
            if (is_bool($value)) {
                Setting::set($key, $value ? 'true' : 'false');
            } else {
                Setting::set($key, $value ?? '');
            }
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Radio Settings updated successfully.')]);

        return redirect()->back();
    }
}
