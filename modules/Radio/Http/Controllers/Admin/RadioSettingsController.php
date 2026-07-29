<?php

namespace Modules\Radio\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Radio\Models\RadioSongHistory;
use Modules\Radio\Models\RadioStationAnalytics;

class RadioSettingsController extends Controller
{
    /**
     * Display Radio Settings.
     */
    public function settings(): Response
    {
        return Inertia::render('radio/Settings', [
            'settings' => [
                'radio_cache_ttl' => (int) Setting::get('radio_cache_ttl', config('radio.cache_ttl')),
                'radio_health_interval' => (int) Setting::get('radio_health_interval', config('radio.health_interval')),
                'radio_metadata_interval' => (int) Setting::get('radio_metadata_interval', config('radio.metadata_interval')),
                'radio_request_timeout' => (int) Setting::get('radio_request_timeout', config('radio.request_timeout')),
                'radio_retry_count' => (int) Setting::get('radio_retry_count', config('radio.retry_count')),
                'radio_seo_default_title' => Setting::get('radio_seo_default_title', 'Radio Platform'),
                'radio_seo_default_description' => Setting::get('radio_seo_default_description', 'Listen to live radio stations'),
                'radio_seo_default_og_image' => Setting::get('radio_seo_default_og_image', ''),
                'radio_seo_meta_keywords' => Setting::get('radio_seo_meta_keywords', 'radio, streaming, live'),
                'genius_api_token' => Setting::get('genius_api_token', ''),
            ],
        ]);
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
            'radio_seo_default_title' => ['nullable', 'string', 'max:255'],
            'radio_seo_default_description' => ['nullable', 'string', 'max:500'],
            'radio_seo_default_og_image' => ['nullable', 'string', 'max:2048'],
            'radio_seo_meta_keywords' => ['nullable', 'string', 'max:500'],
            'genius_api_token' => ['nullable', 'string', 'max:255'],
        ]);

        foreach ($validated as $key => $value) {
            Setting::set($key, $value ?? '');
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Radio Settings updated successfully.')]);

        return redirect()->back();
    }

    public function analytics(): Response
    {
        $topSongs = RadioSongHistory::select('title', 'artist', DB::raw('count(*) as play_count'))
            ->groupBy('title', 'artist')
            ->orderBy('play_count', 'desc')
            ->limit(10)
            ->get();

        $topArtists = RadioSongHistory::select('artist', DB::raw('count(*) as play_count'))
            ->groupBy('artist')
            ->orderBy('play_count', 'desc')
            ->limit(10)
            ->get();

        // Fetch aggregated listener trends for the last 24 hours
        $listenersTrend = RadioStationAnalytics::select('recorded_at', 'listeners_count')
            ->where('recorded_at', '>=', now()->subHours(24))
            ->orderBy('recorded_at', 'asc')
            ->get()
            ->map(fn ($item) => [
                'time' => $item->recorded_at->toIso8601String(),
                'listeners' => $item->listeners_count,
            ]);

        return Inertia::render('radio/Analytics', [
            'topSongs' => $topSongs,
            'topArtists' => $topArtists,
            'listenersTrend' => $listenersTrend,
        ]);
    }

    /**
     * Display integrations page.
     */
    public function integrations(): Response
    {
        return Inertia::render('radio/Integrations');
    }

    /**
     * Display plugins page.
     */
    public function plugins(): Response
    {
        return Inertia::render('radio/Plugins');
    }

    /**
     * Toggle a plugin status.
     */
    public function togglePlugin(Request $request): RedirectResponse
    {
        $request->validate([
            'plugin' => 'required|string|in:lyrics',
            'enabled' => 'required|boolean',
        ]);

        $plugin = $request->input('plugin');
        $enabled = $request->boolean('enabled');

        Setting::set($plugin.'_plugin_enabled', $enabled ? 'true' : 'false');

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $enabled ? __('Plugin enabled successfully.') : __('Plugin disabled successfully.'),
        ]);

        return redirect()->back();
    }
}
