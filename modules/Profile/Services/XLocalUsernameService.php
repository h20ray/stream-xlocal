<?php

namespace Modules\Profile\Services;

use App\Models\User;
use Modules\Profile\Models\XLocalUserProfile;

/**
 * Generates and normalizes unique public profile handles.
 *
 * @author Andoru
 */
class XLocalUsernameService
{
    /**
     * Ensure a profile row exists for the user, creating one lazily.
     */
    public function ensureFor(User $user): XLocalUserProfile
    {
        $existing = XLocalUserProfile::find($user->id);
        if ($existing) {
            return $existing;
        }

        // firstOrCreate guards against concurrent lazy creation (two requests
        // both finding no row and racing to INSERT the same user_id).
        return XLocalUserProfile::firstOrCreate(
            ['user_id' => $user->id],
            [
                'username' => $this->generateUnique($user),
                'visibility' => config('xlocal_profile.default_visibility', XLocalUserProfile::VISIBILITY_PRIVATE),
            ]
        );
    }

    /**
     * Generate a unique username that satisfies the handle pattern.
     */
    public function generateUnique(User $user): string
    {
        $candidate = $this->suggest($user);

        if ($this->isTaken($candidate)) {
            $candidate = substr('user'.$user->id, 0, 30);
        }

        $base = substr($candidate, 0, 24);
        $attempts = 0;

        while ($this->isTaken($candidate) && $attempts < 20) {
            $attempts++;
            $candidate = $base.random_int(100, 999999);
            $candidate = substr($candidate, 0, 30);
        }

        if ($this->isTaken($candidate)) {
            $candidate = substr('u'.bin2hex(random_bytes(8)), 0, 30);
        }

        return $candidate;
    }

    /**
     * Derive a readable handle from the user's display name.
     */
    protected function suggest(User $user): string
    {
        $base = strtolower((string) preg_replace('/[^a-z0-9]+/i', '', $user->name));
        $base = substr($base, 0, 20);

        if (strlen($base) < 3) {
            return 'user'.$user->id;
        }

        return $base;
    }

    /**
     * Normalize a user-supplied handle to lowercase.
     */
    public static function normalize(string $username): string
    {
        return strtolower(trim($username));
    }

    protected function isTaken(string $username): bool
    {
        return XLocalUserProfile::where('username', $username)->exists();
    }
}
