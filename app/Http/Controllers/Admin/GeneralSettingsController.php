<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GeneralSettingsUpdateRequest;
use App\Models\Setting;
use App\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class GeneralSettingsController extends Controller
{
    /**
     * Show the admin general settings page.
     */
    public function edit(): Response
    {
        return Inertia::render('admin/settings/General', [
            'settings' => [
                'site_title' => Setting::get('site_title', config('app.name')),
                'tagline' => Setting::get('tagline', ''),
                'site_icon' => Setting::get('site_icon'),
                'new_user_default_role' => Setting::get('new_user_default_role', UserRole::User->value),
                'site_language' => Setting::get('site_language', 'en'),
                'timezone' => Setting::get('timezone', 'Asia/Jakarta'),
                'date_format' => Setting::get('date_format', 'H:i'),
                'week_starts_on' => Setting::get('week_starts_on', 'Monday'),
            ],
            'supportedLocales' => ['en' => 'English', 'id' => 'Bahasa Indonesia'],
            'timezones' => $this->timezones(),
            'roles' => UserRole::cases(),
        ]);
    }

    /**
     * Update the general settings.
     */
    public function update(GeneralSettingsUpdateRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        Setting::set('site_title', $validated['site_title']);
        Setting::set('tagline', $validated['tagline'] ?? '');
        Setting::set('new_user_default_role', $validated['new_user_default_role']);
        Setting::set('site_language', $validated['site_language']);
        Setting::set('timezone', $validated['timezone']);
        Setting::set('date_format', $validated['date_format']);
        Setting::set('week_starts_on', $validated['week_starts_on']);

        if ($request->hasFile('site_icon')) {
            $path = $request->file('site_icon')->storeAs(
                'public',
                'favicon.'.$request->file('site_icon')->getClientOriginalExtension(),
            );
            Setting::set('site_icon', Storage::url($path));
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('General settings updated.')]);

        return to_route('admin.settings.general.edit');
    }

    /**
     * Get a slim timezone list for the dropdown.
     *
     * @return array<int, array{value: string, label: string}>
     */
    protected function timezones(): array
    {
        return [
            ['value' => 'Asia/Jakarta', 'label' => 'Asia/Jakarta (GMT+7)'],
            ['value' => 'Asia/Makassar', 'label' => 'Asia/Makassar (GMT+8)'],
            ['value' => 'Asia/Jayapura', 'label' => 'Asia/Jayapura (GMT+9)'],
            ['value' => 'Asia/Singapore', 'label' => 'Asia/Singapore (GMT+8)'],
            ['value' => 'Asia/Tokyo', 'label' => 'Asia/Tokyo (GMT+9)'],
            ['value' => 'Asia/Seoul', 'label' => 'Asia/Seoul (GMT+9)'],
            ['value' => 'Asia/Shanghai', 'label' => 'Asia/Shanghai (GMT+8)'],
            ['value' => 'Asia/Kolkata', 'label' => 'Asia/Kolkata (GMT+5:30)'],
            ['value' => 'Asia/Dubai', 'label' => 'Asia/Dubai (GMT+4)'],
            ['value' => 'Europe/London', 'label' => 'Europe/London (GMT+0/+1)'],
            ['value' => 'Europe/Paris', 'label' => 'Europe/Paris (GMT+1/+2)'],
            ['value' => 'Europe/Berlin', 'label' => 'Europe/Berlin (GMT+1/+2)'],
            ['value' => 'America/New_York', 'label' => 'America/New York (GMT-5/-4)'],
            ['value' => 'America/Chicago', 'label' => 'America/Chicago (GMT-6/-5)'],
            ['value' => 'America/Denver', 'label' => 'America/Denver (GMT-7/-6)'],
            ['value' => 'America/Los_Angeles', 'label' => 'America/Los Angeles (GMT-8/-7)'],
            ['value' => 'Pacific/Auckland', 'label' => 'Pacific/Auckland (GMT+12/+13)'],
            ['value' => 'UTC', 'label' => 'UTC'],
        ];
    }
}
