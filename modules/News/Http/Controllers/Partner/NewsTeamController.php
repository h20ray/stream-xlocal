<?php

namespace Modules\News\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Modules\News\Enums\NewsroomRole;
use Modules\News\Services\Editor\NewsroomPresenter;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Services\StationTeam;

/**
 * "Tim Redaksi": newsroom Owners (the station owner and station managers)
 * and global admins add members, change their newsroom role and revoke
 * access. Emails without an account get one plus an invite link.
 *
 * Access is owned by StationTeam. Owners are listed but cannot be changed
 * here: manager access is granted from the admin station screen.
 */
class NewsTeamController extends Controller
{
    public function __construct(private readonly StationTeam $team) {}

    public function index(Request $request, RadioStation $newsStation, NewsroomPresenter $presenter): Response
    {
        Gate::authorize('news.manage-team', $newsStation);

        $members = [];

        $owner = $newsStation->user_id !== null ? User::query()->find($newsStation->user_id) : null;
        if ($owner) {
            $members[] = $this->memberRow($owner, NewsroomRole::Owner, true);
        }

        foreach ($this->team->members($newsStation) as $member) {
            if ($owner && $member->id === $owner->id) {
                continue;
            }

            $access = StationTeam::access($member);
            $isManager = $access === StationTeam::MANAGER;
            $role = $isManager ? NewsroomRole::Owner : NewsroomRole::from((string) $access);

            $members[] = $this->memberRow($member, $role, $isManager);
        }

        return Inertia::render('partner/news/Team', [
            'station' => $presenter->station($newsStation),
            'viewer' => $presenter->viewer($newsStation, $request->user()),
            'members' => $members,
            'roles' => $presenter->roleOptions(),
            'assignableRoles' => StationTeam::newsroomLevels(),
        ]);
    }

    public function store(Request $request, RadioStation $newsStation): RedirectResponse
    {
        Gate::authorize('news.manage-team', $newsStation);

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'role' => ['required', Rule::in(StationTeam::newsroomLevels())],
        ], [], [
            'email' => __('news_admin.team.email'),
            'role' => __('news_admin.team.role'),
        ]);

        $user = $this->team->findByEmail($validated['email']);

        if ($user && $newsStation->newsroomRoleFor($user) === NewsroomRole::Owner) {
            throw ValidationException::withMessages(['email' => __('news_admin.team.is_station_owner')]);
        }

        $user ??= $this->team->createInvitedAccount($validated['email']);

        $this->team->grant($newsStation, $user, $validated['role']);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('news_admin.flash.member_added', [
            'name' => $user->name,
            'role' => NewsroomRole::from($validated['role'])->label(),
        ])]);

        return back();
    }

    public function update(Request $request, RadioStation $newsStation, User $member): RedirectResponse
    {
        Gate::authorize('news.manage-team', $newsStation);
        $this->ensureChangeable($request, $newsStation, $member);

        $validated = $request->validate([
            'role' => ['required', Rule::in(StationTeam::newsroomLevels())],
        ]);

        $this->team->grant($newsStation, $member, $validated['role']);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('news_admin.flash.member_updated', ['name' => $member->name])]);

        return back();
    }

    public function destroy(Request $request, RadioStation $newsStation, User $member): RedirectResponse
    {
        Gate::authorize('news.manage-team', $newsStation);
        $this->ensureChangeable($request, $newsStation, $member);

        $this->team->revoke($newsStation, $member);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('news_admin.flash.member_removed', ['name' => $member->name])]);

        return back();
    }

    /**
     * Only newsroom-only members (editor, author, contributor) are managed
     * here; Owners come from the station owner or manager access.
     */
    private function ensureChangeable(Request $request, RadioStation $station, User $member): void
    {
        abort_if($request->user()?->id === $member->id, 403, __('news_admin.team.cannot_change_self'));

        $role = $station->newsroomRoleFor($member);

        abort_if($role === null, 404);
        abort_if($role === NewsroomRole::Owner, 403, __('news_admin.team.is_station_owner'));
    }

    /**
     * @return array{id: int, name: string, email: string, role: string, role_label: string, is_station_owner: bool}
     */
    private function memberRow(User $user, NewsroomRole $role, bool $isStationOwner): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $role->value,
            'role_label' => $role->label(),
            'is_station_owner' => $isStationOwner,
        ];
    }
}
