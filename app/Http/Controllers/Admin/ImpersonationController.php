<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Impersonation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ImpersonationController extends Controller
{
    public function __construct(private readonly Impersonation $impersonation) {}

    /**
     * Sign in as the given user (super admins only).
     */
    public function store(Request $request, User $user): RedirectResponse
    {
        $this->impersonation->start($request, $user);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('You are now signed in as :name.', ['name' => $user->name]),
        ]);

        return redirect()->route('dashboard');
    }

    /**
     * Return to the super admin account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        if (! $this->impersonation->isImpersonating($request)) {
            return redirect()->route('dashboard');
        }

        if (! $this->impersonation->stop($request)) {
            return redirect()->route('login');
        }

        return redirect()->route('admin.users.index');
    }
}
