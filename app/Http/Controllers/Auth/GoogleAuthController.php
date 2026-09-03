<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use App\UserRole;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Laravel\Socialite\Two\InvalidStateException;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

class GoogleAuthController extends Controller
{
    /**
     * Redirect the user to the Google authentication page.
     */
    public function redirect(): SymfonyRedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    /**
     * Obtain the user information from Google and authenticate.
     */
    public function callback(Request $request): RedirectResponse
    {
        try {
            $driver = Socialite::driver('google');

            try {
                $googleUser = $driver->user();
            } catch (InvalidStateException $e) {
                // Fallback to stateless if session state was lost during cross-site redirect
                if ($driver instanceof AbstractProvider) {
                    $googleUser = $driver->stateless()->user();
                } else {
                    throw $e;
                }
            }

            $googleId = $googleUser->getId();
            if (empty($googleId)) {
                return redirect()->route('login')->with('error', __('auth.google_auth_failed'));
            }

            $email = $googleUser->getEmail();
            $name = $googleUser->getName() ?: $googleUser->getNickname() ?: 'Google User';
            $avatar = $googleUser->getAvatar();

            $user = User::where('google_id', $googleId)->first();

            if (! $user && $email) {
                $user = User::where('email', $email)->first();

                if ($user) {
                    $user->google_id = $googleId;

                    if (! $user->avatar && $avatar) {
                        $user->avatar = $avatar;
                    }

                    if (! $user->email_verified_at) {
                        $user->email_verified_at = Carbon::now();
                    }

                    $user->save();
                }
            }

            if (! $user) {
                if (! $email) {
                    return redirect()->route('login')->with('error', __('auth.google_auth_failed'));
                }

                $defaultRoleValue = Setting::get('new_user_default_role', UserRole::User->value) ?? UserRole::User->value;
                $role = UserRole::tryFrom($defaultRoleValue) ?? UserRole::User;

                $user = new User([
                    'name' => $name,
                    'email' => $email,
                    'google_id' => $googleId,
                    'avatar' => $avatar,
                    'password' => null,
                    'password_changed_at' => Carbon::now(),
                ]);
                $user->role = $role;
                $user->email_verified_at = Carbon::now();
                $user->save();

                event(new Registered($user));
            }

            Auth::login($user, remember: true);

            $request->session()->regenerate();

            $targetRoute = $user->canAccessDashboard()
                ? route('dashboard', absolute: false)
                : route('home', absolute: false);

            return redirect()->intended($targetRoute);
        } catch (Throwable $e) {
            Log::error('Google OAuth callback failed: '.$e->getMessage(), [
                'exception' => $e,
            ]);

            return redirect()->route('login')->with('error', __('auth.google_auth_failed'));
        }
    }
}
