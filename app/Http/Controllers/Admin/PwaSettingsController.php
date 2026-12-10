<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class PwaSettingsController extends Controller
{
    /**
     * Show the PWA settings form.
     */
    public function edit(): Response
    {
        return Inertia::render('admin/settings/Pwa', [
            'settings' => [
                'pwa_name' => Setting::get('pwa_name', Setting::get('site_title', config('app.name', 'Stream xLocal'))),
                'pwa_short_name' => Setting::get('pwa_short_name', Setting::get('site_title', config('app.name', 'Stream xLocal'))),
                'pwa_description' => Setting::get('pwa_description', Setting::get('radio_seo_default_description', 'Stream live radio stations local to you.')),
                'pwa_theme_color' => Setting::get('pwa_theme_color', '#4f46e5'),
                'pwa_background_color' => Setting::get('pwa_background_color', '#0f172a'),
                'pwa_display' => Setting::get('pwa_display', 'standalone'),
                'pwa_orientation' => Setting::get('pwa_orientation', 'any'),
                'pwa_icon' => Setting::get('pwa_icon'),
            ],
            'displays' => [
                ['value' => 'standalone', 'label' => 'Standalone'],
                ['value' => 'minimal-ui', 'label' => 'Minimal UI'],
                ['value' => 'fullscreen', 'label' => 'Fullscreen'],
                ['value' => 'browser', 'label' => 'Browser'],
            ],
            'orientations' => [
                ['value' => 'any', 'label' => 'Any'],
                ['value' => 'natural', 'label' => 'Natural'],
                ['value' => 'portrait', 'label' => 'Portrait'],
                ['value' => 'landscape', 'label' => 'Landscape'],
            ],
        ]);
    }

    /**
     * Update the PWA settings.
     */
    public function update(Request $request): RedirectResponse
    {
        if ($request->has('remove_pwa_icon')) {
            $request->merge([
                'remove_pwa_icon' => $request->boolean('remove_pwa_icon'),
            ]);
        }

        $validated = $request->validate([
            'pwa_name' => ['required', 'string', 'max:255'],
            'pwa_short_name' => ['required', 'string', 'max:255'],
            'pwa_description' => ['nullable', 'string', 'max:500'],
            'pwa_theme_color' => ['required', 'string', 'regex:/^#[a-fA-F0-9]{6}$/'],
            'pwa_background_color' => ['required', 'string', 'regex:/^#[a-fA-F0-9]{6}$/'],
            'pwa_display' => ['required', 'string', 'in:standalone,minimal-ui,fullscreen,browser'],
            'pwa_orientation' => ['required', 'string', 'in:any,natural,portrait,landscape'],
            'pwa_icon' => ['nullable', 'image', 'mimes:png,jpg,jpeg,gif,webp', 'max:4096'],
            'remove_pwa_icon' => ['nullable', 'boolean'],
        ]);

        foreach (['pwa_name', 'pwa_short_name', 'pwa_description', 'pwa_theme_color', 'pwa_background_color', 'pwa_display', 'pwa_orientation'] as $key) {
            Setting::set($key, $validated[$key] ?? '');
        }

        if ($request->hasFile('pwa_icon')) {
            $this->deleteOldPwaIcon();

            $path = $request->file('pwa_icon')->storeAs('', 'pwa_icon.png', 'public');

            if ($path !== false) {
                Setting::set('pwa_icon', Storage::disk('public')->url($path));
            }
        } elseif ($request->boolean('remove_pwa_icon')) {
            $this->deleteOldPwaIcon();
            Setting::set('pwa_icon', null);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('settings.pwa.save_success'),
        ]);

        return to_route('admin.settings.pwa.edit');
    }

    /**
     * Delete the old PWA icon file from storage.
     */
    private function deleteOldPwaIcon(): void
    {
        $oldIcon = Setting::get('pwa_icon');

        if (! $oldIcon) {
            return;
        }

        $oldPath = preg_match('#/?storage/(.+)$#', $oldIcon, $matches)
            ? ltrim($matches[1], '/')
            : ltrim(str_replace(Storage::url(''), '', $oldIcon), '/');

        if ($oldPath !== '' && ! str_contains($oldPath, '..') && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }
    }
}
