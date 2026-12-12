<?php

namespace Modules\Radio\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Services\StationTeam;

/**
 * "Station team" card on the admin station screen: give an email one access
 * level (manager, editor, author, contributor), change or revoke it, and
 * resend pending invites. Unknown emails get an account only after the admin
 * confirms (create_account), then receive an invite link.
 */
class StationTeamController extends Controller
{
    public function __construct(private readonly StationTeam $team) {}

    public function store(Request $request, int $id): RedirectResponse
    {
        Gate::authorize('radio.update');

        $station = RadioStation::findOrFail($id);

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'access' => ['required', Rule::in(StationTeam::accessLevels())],
            'create_account' => ['boolean'],
        ]);

        $user = $this->team->findByEmail($validated['email']);

        if (! $user && ! $request->boolean('create_account')) {
            return back()->withErrors([
                'create_account' => __('No account uses this email yet. Create one and email an invite?'),
            ]);
        }

        $isNewAccount = $user === null;
        $user ??= $this->team->createInvitedAccount($validated['email']);

        $this->team->grant($station, $user, $validated['access']);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $isNewAccount
                ? __('Account created for :email and the invite was sent.', ['email' => $user->email])
                : __(':name was added to :station.', ['name' => $user->name, 'station' => $station->name]),
        ]);

        return back();
    }

    public function update(Request $request, int $id, User $user): RedirectResponse
    {
        Gate::authorize('radio.update');

        $station = $this->stationWithMember($id, $user);

        $validated = $request->validate([
            'access' => ['required', Rule::in(StationTeam::accessLevels())],
        ]);

        $this->team->grant($station, $user, $validated['access']);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Access for :name was updated.', ['name' => $user->name]),
        ]);

        return back();
    }

    public function destroy(int $id, User $user): RedirectResponse
    {
        Gate::authorize('radio.update');

        $station = $this->stationWithMember($id, $user);

        $this->team->revoke($station, $user);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __(':name was removed from :station.', ['name' => $user->name, 'station' => $station->name]),
        ]);

        return back();
    }

    public function resendInvite(int $id, User $user): RedirectResponse
    {
        Gate::authorize('radio.update');

        $this->stationWithMember($id, $user);

        abort_unless(StationTeam::isPending($user), 422);

        $sent = $this->team->sendInvite($user);

        Inertia::flash('toast', $sent
            ? ['type' => 'success', 'message' => __('Invite sent to :email.', ['email' => $user->email])]
            : ['type' => 'error', 'message' => __('The invite email could not be sent. Try again later.')]);

        return back();
    }

    private function stationWithMember(int $id, User $user): RadioStation
    {
        $station = RadioStation::findOrFail($id);

        abort_unless($station->teamMembers()->where('users.id', $user->id)->exists(), 404);

        return $station;
    }
}
