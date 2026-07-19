<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ThemeSettingsController extends Controller
{
    /**
     * Show the theme settings edit form.
     */
    public function edit(): Response
    {
        return Inertia::render('admin/settings/Theme', [
            'themeSettings' => [
                'theme' => Setting::get('theme', 'xlocal'),
                'base_color' => Setting::get('base_color', 'xlocal'),
                'radius' => Setting::get('radius', '0.5'),
            ],
        ]);
    }

    /**
     * Update the global theme settings in the database.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'theme' => 'required|string|in:xlocal,zinc,slate,stone,gray,neutral,red,rose,orange,green,blue,yellow,violet',
            'base_color' => 'required|string|in:xlocal,zinc,slate,stone,gray,neutral',
            'radius' => 'required|string|in:0,0.3,0.5,0.75,1.0',
        ]);

        Setting::set('theme', $validated['theme']);
        Setting::set('base_color', $validated['base_color']);
        Setting::set('radius', $validated['radius']);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('settings.theme.save_success'),
        ]);

        return to_route('admin.settings.theme.edit');
    }
}
