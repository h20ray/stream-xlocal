<?php

namespace Modules\News\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Modules\News\Enums\NewsroomRole;
use Modules\News\Services\Editor\NewsroomPresenter;
use Modules\Radio\Models\RadioStation;

/**
 * "Tim Redaksi": the station owner (and global admins) invite existing
 * xlocal accounts, change their newsroom role and revoke access.
 *
 * The role lives in radio_station_user.newsroom_role. Revoking sets it to
 * null and never detaches the row, which may also carry a manager role.
 * The station owner (radio_stations.user_id) is always Owner and cannot be
 * changed or removed here.
 */
class NewsTeamController extends Controller
{
    private const PIVOT_TABLE = 'radio_station_user';

    public function index(Request $request, RadioStation $newsStation, NewsroomPresenter $presenter): Response
    {
        Gate::authorize('news.manage-team', $newsStation);

        $members = [];

        $owner = $newsStation->user_id !== null ? User::query()->find($newsStation->user_id) : null;
        if ($owner) {
            $members[] = $this->memberRow($owner, NewsroomRole::Owner, true);
        }

        foreach ($newsStation->newsroomMembers()->orderBy('name')->get() as $member) {
            if ($owner && $member->id === $owner->id) {
                continue;
            }

            $role = NewsroomRole::tryFrom((string) $member->getRelationValue('pivot')?->getAttribute('newsroom_role'));
            if ($role) {
                $members[] = $this->memberRow($member, $role, false);
            }
        }

        return Inertia::render('partner/news/Team', [
            'station' => $presenter->station($newsStation),
            'viewer' => $presenter->viewer($newsStation, $request->user()),
            'members' => $members,
            'roles' => $presenter->roleOptions(),
            'assignableRoles' => $this->assignableRoles(),
            'registerUrl' => route('register'),
        ]);
    }

    public function store(Request $request, RadioStation $newsStation): RedirectResponse
    {
        Gate::authorize('news.manage-team', $newsStation);

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'role' => ['required', Rule::in($this->assignableRoles())],
        ], [], [
            'email' => __('news_admin.team.email'),
            'role' => __('news_admin.team.role'),
        ]);

        $user = User::query()->where('email', Str::lower($validated['email']))->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'email' => __('news_admin.team.no_account', ['url' => route('register')]),
            ]);
        }

        if ($newsStation->user_id === $user->id) {
            throw ValidationException::withMessages(['email' => __('news_admin.team.is_station_owner')]);
        }

        $this->setRole($newsStation, $user, $validated['role']);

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
            'role' => ['required', Rule::in($this->assignableRoles())],
        ]);

        $this->setRole($newsStation, $member, $validated['role']);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('news_admin.flash.member_updated', ['name' => $member->name])]);

        return back();
    }

    public function destroy(Request $request, RadioStation $newsStation, User $member): RedirectResponse
    {
        Gate::authorize('news.manage-team', $newsStation);
        $this->ensureChangeable($request, $newsStation, $member);

        $newsStation->newsroomMembers()->updateExistingPivot($member->id, ['newsroom_role' => null]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('news_admin.flash.member_removed', ['name' => $member->name])]);

        return back();
    }

    /**
     * Roles the team screen can hand out. Owner stays tied to the station's
     * owner account.
     *
     * @return list<string>
     */
    private function assignableRoles(): array
    {
        return [NewsroomRole::Editor->value, NewsroomRole::Author->value, NewsroomRole::Contributor->value];
    }

    private function ensureChangeable(Request $request, RadioStation $station, User $member): void
    {
        abort_if($station->user_id === $member->id, 403, __('news_admin.team.is_station_owner'));
        abort_if($request->user()?->id === $member->id, 403, __('news_admin.team.cannot_change_self'));
        abort_unless($station->newsroomMembers()->where('users.id', $member->id)->exists(), 404);
    }

    private function setRole(RadioStation $station, User $user, string $role): void
    {
        $hasRow = DB::table(self::PIVOT_TABLE)
            ->where('station_id', $station->id)
            ->where('user_id', $user->id)
            ->exists();

        if ($hasRow) {
            DB::table(self::PIVOT_TABLE)
                ->where('station_id', $station->id)
                ->where('user_id', $user->id)
                ->update(['newsroom_role' => $role, 'updated_at' => now()]);

            return;
        }

        $station->newsroomMembers()->attach($user->id, ['newsroom_role' => $role]);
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
