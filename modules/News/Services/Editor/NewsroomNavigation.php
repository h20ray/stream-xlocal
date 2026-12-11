<?php

namespace Modules\News\Services\Editor;

use App\Models\User;
use App\UserRole;
use Modules\News\Services\NewsroomSettings;
use Modules\Radio\Models\RadioStation;

/**
 * Which newsrooms a user can open, for the partner sidebar "Berita" entry,
 * the user menu link and the /partner/newsroom redirect.
 */
class NewsroomNavigation
{
    /**
     * Stations whose newsroom the user may open: stations they own plus
     * stations where they hold a newsroom role (every station for global
     * admins), limited to newsrooms that are
     * available (premium + enabled). Same rule as the `news.access` gate.
     *
     * @return list<array{id: int, name: string}>
     */
    public function stationsFor(User $user): array
    {
        $isGlobalAdmin = in_array($user->role, [UserRole::SuperAdmin, UserRole::Admin], true);

        $stations = RadioStation::query()
            ->unless($isGlobalAdmin, fn ($query) => $query->where(function ($query) use ($user): void {
                $query->where('user_id', $user->id)
                    ->orWhereIn('id', $user->newsroomStations()->select('radio_stations.id'));
            }))
            ->orderBy('name')
            ->limit(50)
            ->get();

        $list = [];
        foreach ($stations as $station) {
            if (NewsroomSettings::isAvailable($station)) {
                $list[] = ['id' => $station->id, 'name' => $station->name];
            }
        }

        return $list;
    }
}
