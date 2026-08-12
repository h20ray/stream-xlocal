<?php

namespace Modules\Profile\Services;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use Modules\Profile\Models\XLocalUserProfile;
use Modules\Radio\Models\RadioStation;
use Modules\Reward\Models\XLocalListeningSession;
use Modules\Reward\Models\XLocalRewardEvent;
use Modules\Reward\Models\XLocalUserListeningStat;
use Modules\Reward\Models\XLocalUserRewardBalance;
use Modules\Reward\Services\XLocalLevelProgressionService;

/**
 * Assembles the unified profile payload from Profile, Radio, and Reward data.
 *
 * @author Andoru
 */
class XLocalProfileAggregatorService
{
    public function __construct(
        protected XLocalLevelProgressionService $progressionService
    ) {}

    /**
     * Lightweight summary shared to every authenticated page (header/sidebar).
     *
     * @return array<string, mixed>|null
     */
    public function summary(User $user): ?array
    {
        // The shell shares this on every authenticated request, so cache it
        // briefly to avoid 4 DB queries per page load. Invalidated on identity
        // edit and on lazy profile creation (see the settings controller).
        return Cache::remember("profile.summary.{$user->id}", 60, function () use ($user): ?array {
            $profile = XLocalUserProfile::find($user->id);

            if (! $profile) {
                return null;
            }

            $balance = XLocalUserRewardBalance::where('user_id', $user->id)->first()
                ?? new XLocalUserRewardBalance(['points' => 0, 'xp' => 0, 'level' => 1]);

            $stats = XLocalUserListeningStat::where('user_id', $user->id)->first()
                ?? new XLocalUserListeningStat(['current_streak_days' => 0]);

            $progression = $this->progressionService->calculateProgression($balance->xp);

            return [
                'username' => $profile->username,
                'avatar_url' => $profile->avatar_url,
                'level' => $progression['level'],
                'xp' => $balance->xp,
                'points' => $balance->points,
                'current_streak_days' => $stats->current_streak_days,
                'profile_url' => route('profile.show', $profile->username),
            ];
        });
    }

    /**
     * Full payload for the public profile page.
     *
     * @return array<string, mixed>
     */
    public function payload(XLocalUserProfile $profile, ?User $viewer): array
    {
        $user = $profile->user;

        if (! $user) {
            abort(404);
        }

        $balance = XLocalUserRewardBalance::where('user_id', $user->id)->first()
            ?? new XLocalUserRewardBalance(['points' => 0, 'xp' => 0, 'level' => 1]);

        $stats = XLocalUserListeningStat::where('user_id', $user->id)->first()
            ?? new XLocalUserListeningStat([
                'total_seconds' => 0,
                'total_eligible_seconds' => 0,
                'total_sessions' => 0,
                'unique_stations_count' => 0,
                'current_streak_days' => 0,
            ]);

        $progression = $this->progressionService->calculateProgression($balance->xp);

        return [
            'profile' => [
                'username' => $profile->username,
                'name' => $user->name,
                'bio' => $profile->bio,
                'location' => $profile->location,
                'website' => $profile->website,
                'avatar_url' => $profile->avatar_url,
                'banner_url' => $profile->banner_url,
                'visibility' => $profile->visibility,
                'member_since' => $user->created_at?->toDateString(),
                'is_owner' => $viewer?->id === $user->id,
            ],
            'rewards' => [
                'points' => $balance->points,
                'xp' => $balance->xp,
                'level' => $progression['level'],
                'currentLevelXP' => $progression['currentLevelXP'],
                'nextLevelXP' => $progression['nextLevelXP'],
                'progress' => $progression['progress'],
            ],
            'stats' => [
                'totalEligibleSeconds' => $stats->total_eligible_seconds,
                'totalSessions' => $stats->total_sessions,
                'currentStreakDays' => $stats->current_streak_days,
            ],
            'recentStations' => $this->recentStations($user),
            'favoriteStations' => $this->favoriteStations($user),
            'history' => $this->rewardHistory($user),
        ];
    }

    /**
     * Most recently listened stations, deduplicated by station.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function recentStations(User $user): array
    {
        return XLocalListeningSession::query()
            ->where('user_id', $user->id)
            ->with(['station' => fn ($query) => $query->with(['routeAlias', 'metadataCache', 'activePromotions'])])
            ->latest('started_at')
            ->limit(30)
            ->get()
            ->unique('station_id')
            ->take(6)
            ->map(fn (XLocalListeningSession $session) => $this->stationCard($session->station, $session->started_at))
            ->values()
            ->toArray();
    }

    /**
     * Stations the user follows (heart on station pages), newest follow first.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function favoriteStations(User $user): array
    {
        return $user->followedStations()
            ->public()
            ->with(['routeAlias', 'metadataCache', 'activePromotions'])
            ->orderByDesc('radio_station_follows.created_at')
            ->limit(12)
            ->get()
            ->map(fn (RadioStation $station) => $this->stationCard($station, null))
            ->values()
            ->toArray();
    }

    /**
     * Latest reward ledger events for the user.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function rewardHistory(User $user): array
    {
        return XLocalRewardEvent::where('user_id', $user->id)
            ->latest('created_at')
            ->limit(10)
            ->get()
            ->map(fn (XLocalRewardEvent $event) => [
                'id' => $event->id,
                'type' => $event->type,
                'amount' => $event->amount,
                'currency' => $event->currency,
                'created_at' => $event->created_at->toIso8601String(),
            ])
            ->values()
            ->toArray();
    }

    /**
     * Shared station card shape used by favorites and recent lists.
     *
     * @return array<string, mixed>
     */
    protected function stationCard(?RadioStation $station, ?CarbonInterface $listenedAt): array
    {
        if (! $station) {
            return [];
        }

        return [
            'id' => $station->id,
            'name' => $station->name,
            'slug' => $station->slug,
            'country' => $station->country,
            'country_code' => null,
            'genre' => $station->genre,
            'logo_url' => $station->logo_url,
            'is_premium' => $station->isPremium(),
            'custom_slug' => $station->custom_slug,
            'route_alias' => $station->routeAlias?->alias,
            'listeners' => $station->metadataCache->listeners ?? 0,
            'last_listened_at' => $listenedAt?->toIso8601String(),
        ];
    }
}
