<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GeneralSettingsUpdateRequest;
use App\Models\Setting;
use App\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class GeneralSettingsController extends Controller
{
    /**
     * Show the admin general settings page.
     */
    public function edit(Request $request): Response
    {
        $availableRoles = $request->user()?->role === UserRole::SuperAdmin
            ? array_values(array_filter(UserRole::cases(), fn (UserRole $role): bool => $role !== UserRole::SuperAdmin))
            : [UserRole::User];

        return Inertia::render('admin/settings/General', [
            'settings' => [
                'site_title' => Setting::get('site_title', config('app.name')),
                'tagline' => Setting::get('tagline', ''),
                'site_icon' => Setting::get('site_icon'),
                'new_user_default_role' => Setting::get('new_user_default_role', UserRole::User->value),
                'site_language' => Setting::get('site_language', 'en'),
                'timezone' => Setting::get('timezone', 'Asia/Jakarta'),
                'date_format' => Setting::get('date_format', 'j F Y'),
                'time_format' => Setting::get('time_format', 'H:i'),
                'week_starts_on' => Setting::get('week_starts_on', 'Monday'),
                'analytics_provider' => Setting::get('analytics_provider', 'none'),
                'analytics_domain' => Setting::get('analytics_domain', ''),
                'analytics_id' => Setting::get('analytics_id', ''),
            ],
            'supportedLocales' => ['en' => 'English', 'id' => 'Bahasa Indonesia'],
            'timezones' => $this->timezones(),
            'roles' => array_map(fn (UserRole $role) => [
                'name' => $role->name,
                'value' => $role->value,
            ], $availableRoles),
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
        Setting::set('time_format', $validated['time_format']);
        Setting::set('week_starts_on', $validated['week_starts_on']);
        Setting::set('analytics_provider', $validated['analytics_provider'] ?? 'none');
        Setting::set('analytics_domain', $validated['analytics_domain'] ?? '');
        Setting::set('analytics_id', $validated['analytics_id'] ?? '');

        if ($request->hasFile('site_icon')) {
            $this->deleteOldSiteIcon();

            $stored = $this->processAndResizeFavicon($request->file('site_icon'));

            if (! $stored) {
                // Fall back to storing the original uploaded file when processing fails
                $path = $request->file('site_icon')->storeAs('', 'favicon.png', 'public');

                if ($path !== false) {
                    Setting::set('site_icon', Storage::disk('public')->url($path));
                }
            }
        } elseif ($request->boolean('remove_site_icon')) {
            $this->deleteOldSiteIcon();
            Setting::set('site_icon', null);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('settings.general.save_success')]);

        return to_route('admin.settings.general.edit');
    }

    /**
     * Delete the old site icon file from storage.
     */
    private function deleteOldSiteIcon(): void
    {
        $oldIcon = Setting::get('site_icon');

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

    /**
     * Process and resize the uploaded favicon to 256×256 PNG.
     *
     * Returns true if the image was successfully processed and saved.
     */
    private function processAndResizeFavicon(UploadedFile $file): bool
    {
        $realPath = $file->getRealPath();

        if (! $realPath) {
            return false;
        }

        $fileContents = file_get_contents($realPath);

        if ($fileContents === false) {
            return false;
        }

        $source = @imagecreatefromstring($fileContents);

        if ($source === false) {
            return false;
        }

        $resized = imagecreatetruecolor(256, 256);

        if ($resized === false) {
            imagedestroy($source);

            return false;
        }

        try {
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);

            if ($transparent === false) {
                return false;
            }

            imagefill($resized, 0, 0, $transparent);
            imagecopyresampled(
                $resized, $source,
                0, 0, 0, 0,
                256, 256,
                imagesx($source), imagesy($source),
            );

            $savePath = Storage::disk('public')->path('favicon.png');

            if (! imagepng($resized, $savePath)) {
                return false;
            }

            Setting::set('site_icon', Storage::url('favicon.png'));

            return true;
        } finally {
            imagedestroy($source);
            imagedestroy($resized);
        }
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
