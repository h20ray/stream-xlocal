<?php

namespace Modules\Radio\Services;

use App\Models\User;
use App\UserRole;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Modules\News\Enums\NewsroomRole;
use Modules\Radio\Models\RadioStation;

/**
 * Single owner of who can work on a station (radio_station_user).
 *
 * Every member has exactly one access level:
 *  - manager: manages the station and is the newsroom Owner (pivot role = manager);
 *  - editor / author / contributor: newsroom only (pivot newsroom_role).
 *
 * Accounts that do not exist yet are created here and receive a password
 * reset link as their invite. Completing that reset verifies the email
 * (see ResetUserPassword), so an invited member can start right away.
 */
class StationTeam
{
    public const MANAGER = 'manager';

    private const TABLE = 'radio_station_user';

    /**
     * Access levels that can be granted, highest first.
     *
     * @return list<string>
     */
    public static function accessLevels(): array
    {
        return [self::MANAGER, ...self::newsroomLevels()];
    }

    /**
     * Newsroom-only access levels (Owner is never handed out directly: it
     * comes with the manager access level).
     *
     * @return list<string>
     */
    public static function newsroomLevels(): array
    {
        return [NewsroomRole::Editor->value, NewsroomRole::Author->value, NewsroomRole::Contributor->value];
    }

    /**
     * Members of the station that hold an access level, ordered by name.
     * Each user carries the pivot (role, newsroom_role); read it with access().
     *
     * @return Collection<int, User>
     */
    public function members(RadioStation $station): Collection
    {
        return $station->teamMembers()
            ->orderBy('name')
            ->get()
            ->filter(fn (User $member): bool => self::access($member) !== null)
            ->values();
    }

    /**
     * Team rows for the admin station screen.
     *
     * @return list<array{id: int, name: string, email: string, access: string, pending: bool}>
     */
    public function rows(RadioStation $station): array
    {
        $rows = [];

        foreach ($this->members($station) as $member) {
            $rows[] = [
                'id' => $member->id,
                'name' => $member->name,
                'email' => $member->email,
                'access' => (string) self::access($member),
                'pending' => self::isPending($member),
            ];
        }

        return $rows;
    }

    /**
     * Access level of a member loaded through RadioStation::teamMembers().
     */
    public static function access(User $member): ?string
    {
        $pivot = $member->getRelationValue('pivot');

        if ($pivot?->getAttribute('role') === self::MANAGER) {
            return self::MANAGER;
        }

        $newsroomRole = $pivot?->getAttribute('newsroom_role');

        return in_array($newsroomRole, self::newsroomLevels(), true) ? $newsroomRole : null;
    }

    /**
     * An invite is pending until the account proves it owns its email
     * (password reset from the invite link, email verification or Google).
     */
    public static function isPending(User $user): bool
    {
        return $user->email_verified_at === null;
    }

    public function findByEmail(string $email): ?User
    {
        return User::query()->where('email', Str::lower(trim($email)))->first();
    }

    /**
     * Create a listener account for an invited email and send the invite.
     */
    public function createInvitedAccount(string $email): User
    {
        $email = Str::lower(trim($email));

        $user = new User;
        $user->name = Str::before($email, '@');
        $user->email = $email;
        $user->password = Str::password(16);
        $user->role = UserRole::User;
        $user->save();

        $this->sendInvite($user);

        return $user;
    }

    /**
     * Send (or resend) the invite: a password reset link that lets the
     * member choose their own password. Mail failures are logged, not thrown,
     * so the access grant always holds.
     */
    public function sendInvite(User $user): bool
    {
        try {
            return Password::sendResetLink(['email' => $user->email]) === Password::RESET_LINK_SENT;
        } catch (\Throwable $e) {
            Log::warning('Failed to send station team invite', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Give the user exactly one access level on the station, replacing any
     * previous one. Listener accounts become RadioManager when they manage a
     * station and fall back to listener when they no longer manage any.
     */
    public function grant(RadioStation $station, User $user, string $access): void
    {
        if (! in_array($access, self::accessLevels(), true)) {
            throw new \InvalidArgumentException("Unknown station access level [{$access}].");
        }

        $isManager = $access === self::MANAGER;

        DB::transaction(function () use ($station, $user, $access, $isManager): void {
            $values = [
                'role' => $isManager ? self::MANAGER : 'viewer',
                'newsroom_role' => $isManager ? null : $access,
                'updated_at' => now(),
            ];

            $row = DB::table(self::TABLE)->where('station_id', $station->id)->where('user_id', $user->id);

            if ($row->exists()) {
                $row->update($values);
            } else {
                DB::table(self::TABLE)->insert($values + [
                    'station_id' => $station->id,
                    'user_id' => $user->id,
                    'created_at' => now(),
                ]);
            }

            if ($isManager && $user->role === UserRole::User) {
                $user->role = UserRole::RadioManager;
                $user->save();
            }

            $this->demoteIfNoLongerManaging($user);
        });
    }

    /**
     * Sync the stations this user manages via the radio_station_user pivot.
     *
     * Leaves any unrelated newsroom-only rows untouched and does not demote
     * the user's global role when an admin explicitly clears assignments.
     *
     * @param  array<int, int|string>  $stationIds
     */
    public function syncManagedStations(User $user, array $stationIds): void
    {
        $normalizedIds = array_values(array_unique(array_filter(
            array_map('intval', $stationIds),
            fn (int $id): bool => $id > 0,
        )));

        DB::transaction(function () use ($user, $normalizedIds): void {
            $deleteQuery = DB::table(self::TABLE)
                ->where('user_id', $user->id)
                ->where('role', self::MANAGER);

            if ($normalizedIds !== []) {
                $deleteQuery->whereNotIn('station_id', $normalizedIds);
            }

            $deleteQuery->delete();

            $now = now();

            foreach ($normalizedIds as $stationId) {
                $row = DB::table(self::TABLE)
                    ->where('station_id', $stationId)
                    ->where('user_id', $user->id);

                $values = [
                    'role' => self::MANAGER,
                    'newsroom_role' => null,
                    'updated_at' => $now,
                ];

                if ($row->exists()) {
                    $row->update($values);
                } else {
                    DB::table(self::TABLE)->insert($values + [
                        'station_id' => $stationId,
                        'user_id' => $user->id,
                        'created_at' => $now,
                    ]);
                }
            }
        });
    }

    /**
     * Remove every access the user has on the station.
     */
    public function revoke(RadioStation $station, User $user): void
    {
        DB::transaction(function () use ($station, $user): void {
            DB::table(self::TABLE)->where('station_id', $station->id)->where('user_id', $user->id)->delete();

            $this->demoteIfNoLongerManaging($user);
        });
    }

    private function demoteIfNoLongerManaging(User $user): void
    {
        if ($user->role !== UserRole::RadioManager) {
            return;
        }

        $stillManaging = DB::table(self::TABLE)
            ->where('user_id', $user->id)
            ->where('role', self::MANAGER)
            ->exists();

        if (! $stillManaging) {
            $user->role = UserRole::User;
            $user->save();
        }
    }
}
