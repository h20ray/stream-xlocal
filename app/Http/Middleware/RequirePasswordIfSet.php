<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Http\Request;

class RequirePasswordIfSet extends RequirePassword
{
    /**
     * Determine if the confirmation timeout has expired.
     *
     * @param  Request  $request
     * @param  int|null  $passwordTimeoutSeconds
     */
    protected function shouldConfirmPassword($request, $passwordTimeoutSeconds = null): bool
    {
        // Users authenticated via OAuth without a password cannot confirm a password.
        if (! $request->user() || ! $request->user()->hasPassword()) {
            return false;
        }

        return parent::shouldConfirmPassword($request, $passwordTimeoutSeconds);
    }
}
