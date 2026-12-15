<?php

namespace Modules\News\Services\Editor;

use App\Models\User;
use App\UserRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Modules\News\Services\NewsroomSettings;
use Modules\Radio\Models\RadioStation;

/**
 * Which newsrooms a user can open, for the partner sidebar "Berita" entry,
 * the user menu link and the /partner/newsroom portal.
 */
class NewsroomNavigation
{
    /**
     * Stations whose newsroom the user may open: stations they own plus
     * stations where they hold a newsroom role (every station for global
     * admins), limited to newsrooms that are available (premium + enabled).
     * Same rule as the `news.access` gate.
     *
     * Runs on every Inertia request (shared prop), so it stays at a fixed number of queries.
     *
     * @return list<array{id: int, name: string, can_manage_categories: bool, can_manage_team: bool}>
     */
    public function stationsFor(User $user): array
    {
        $isGlobalAdmin = self::isGlobalAdmin($user);
        $list = [];

        $with = $isGlobalAdmin ? [] : ['teamMembers' => fn ($query) => $query->whereKey($user->id)];

        foreach ($this->premiumStations($user, ['id', 'name', 'user_id', 'settings_json'], $with) as $station) {
            if (NewsroomSettings::isAvailable($station)) {
                $role = $isGlobalAdmin ? null : $station->newsroomRoleFor($user);
                $list[] = [
                    'id' => $station->id,
                    'name' => $station->name,
                    'can_manage_categories' => $isGlobalAdmin || ($role?->canManageCategories() ?? false),
                    'can_manage_team' => $isGlobalAdmin || ($role?->canManageTeam() ?? false),
                ];
            }
        }

        return $list;
    }

    /**
     * Premium stations within the user's reach, ordered by name, with
     * active promotions eager-loaded. Premium is filtered in SQL so the list
     * never depends on how many non-premium stations exist; the enabled flag
     * is left to NewsroomSettings::isAvailable(), the single owner of that
     * rule.
     *
     * @param  list<string>  $columns
     * @param  array<array-key, mixed>  $with  Extra relations to eager-load.
     * @return Collection<int, RadioStation>
     */
    public function premiumStations(User $user, array $columns = ['*'], array $with = []): Collection
    {
        return RadioStation::query()
            ->promoted('premium')
            ->unless(self::isGlobalAdmin($user), fn (Builder $query) => $query->where(function (Builder $query) use ($user): void {
                $query->where('user_id', $user->id)
                    ->orWhereIn('id', $user->newsroomStations()->select('radio_stations.id'));
            }))
            ->with(['activePromotions', ...$with])
            ->orderBy('name')
            ->get($columns);
    }

    public static function isGlobalAdmin(User $user): bool
    {
        return in_array($user->role, [UserRole::SuperAdmin, UserRole::Admin], true);
    }
}
