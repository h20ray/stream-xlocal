<?php

namespace App\Http\Middleware;

use App\Services\Impersonation;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * While a super admin is signed in as someone else, block everything that
 * changes how that account signs in or who owns it: password, two-factor,
 * passkeys, profile email/identity, account deletion, verification emails,
 * password confirmation, and starting another impersonation.
 */
class RestrictImpersonation
{
    /**
     * Route names blocked while impersonating.
     *
     * @var list<string>
     */
    private const BLOCKED_ROUTES = [
        'admin.users.impersonate',
        'force-password-change.*',
        'passkey.*',
        'password.confirm*',
        'profile.destroy',
        'profile.identity.update',
        'profile.update',
        'security.edit',
        'two-factor.*',
        'user-password.update',
        'verification.send',
    ];

    public function __construct(private readonly Impersonation $impersonation) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->hasSession()
            && $this->impersonation->isImpersonating($request)
            && $request->routeIs(...self::BLOCKED_ROUTES)) {
            abort(403, __('This action is not available while signed in as another user.'));
        }

        return $next($request);
    }
}
