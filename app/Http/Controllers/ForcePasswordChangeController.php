<?php

namespace App\Http\Controllers;

use App\Http\Requests\ForcePasswordChangeRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class ForcePasswordChangeController extends Controller
{
    /**
     * Show the force password change page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('auth/ForcePasswordChange');
    }

    /**
     * Update the user's password and mark it as changed.
     */
    public function update(ForcePasswordChangeRequest $request): RedirectResponse
    {
        $user = $request->user();

        $user->forceFill([
            'password' => Hash::make($request->validated('password')),
            'password_changed_at' => now(),
        ])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Password changed successfully.')]);

        return redirect()->intended(route('dashboard'));
    }
}
