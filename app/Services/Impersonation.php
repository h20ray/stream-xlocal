<?php

namespace App\Services;

use App\Models\User;
use App\UserRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * "Login as": a super admin signs in as another account to see exactly what
 * it sees, without knowing its password. The super admin's id is kept in the
 * session and the session id is regenerated on every switch.
 *
 * Security-sensitive actions are blocked while impersonating
 * (see App\Http\Middleware\RestrictImpersonation).
 */
class Impersonation
{
    public const SESSION_KEY = 'impersonator_id';

    public function canImpersonate(User $actor, User $target): bool
    {
        return $actor->role === UserRole::SuperAdmin
            && $actor->id !== $target->id
            && $target->role !== UserRole::SuperAdmin;
    }

    public function isImpersonating(Request $request): bool
    {
        return $request->session()->has(self::SESSION_KEY);
    }

    public function impersonator(Request $request): ?User
    {
        $id = $request->session()->get(self::SESSION_KEY);

        return is_int($id) ? User::query()->whereKey($id)->first() : null;
    }

    public function start(Request $request, User $target): void
    {
        $actor = $request->user();

        abort_if($this->isImpersonating($request), 403);
        abort_unless($actor instanceof User && $this->canImpersonate($actor, $target), 403);

        Auth::guard('web')->login($target);
        $request->session()->regenerate();
        $request->session()->put(self::SESSION_KEY, $actor->id);

        Log::info('Impersonation started', [
            'impersonator_id' => $actor->id,
            'user_id' => $target->id,
            'ip' => $request->ip(),
        ]);
    }

    /**
     * Return to the super admin account. When that account no longer exists
     * or lost the super admin role, the session is signed out instead.
     */
    public function stop(Request $request): bool
    {
        $impersonator = $this->impersonator($request);
        $userId = $request->user()?->id;

        $request->session()->forget(self::SESSION_KEY);

        if (! $impersonator || $impersonator->role !== UserRole::SuperAdmin) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return false;
        }

        Auth::guard('web')->login($impersonator);
        $request->session()->regenerate();

        Log::info('Impersonation stopped', [
            'impersonator_id' => $impersonator->id,
            'user_id' => $userId,
            'ip' => $request->ip(),
        ]);

        return true;
    }
}
