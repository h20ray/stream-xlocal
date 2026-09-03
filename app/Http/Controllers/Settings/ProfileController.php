<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\UserRole;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Profile\Services\XLocalUsernameService;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        $profile = app(XLocalUsernameService::class)->ensureFor($request->user());

        // The middleware already cached the (null) summary for this request;
        // drop it so the shell picks up the freshly created profile next page.
        if ($profile->wasRecentlyCreated) {
            Cache::forget('profile.summary.'.$request->user()->getAuthIdentifier());
        }

        return Inertia::render('settings/Profile', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
            'profileIdentity' => [
                'name' => $request->user()->name,
                'username' => $profile->username,
                'bio' => $profile->bio,
                'location' => $profile->location,
                'website' => $profile->website,
                'avatar_url' => $profile->avatar_url,
                'banner_url' => $profile->banner_url,
                'visibility' => $profile->visibility,
            ],
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile updated.')]);

        return to_route('profile.edit');
    }

    /**
     * Delete the user's profile.
     */
    public function destroy(ProfileDeleteRequest $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->role === UserRole::SuperAdmin) {
            abort(403, 'Super admin accounts cannot be deleted.');
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
