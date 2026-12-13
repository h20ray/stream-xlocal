<?php

namespace Modules\News\Services\Editor;

use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Modules\News\Enums\NewsPostStatus;
use Modules\News\Models\NewsPost;
use Modules\News\Services\NewsroomSettings;
use Modules\Radio\Models\RadioStation;

/**
 * Cards for the /partner/newsroom portal: every newsroom the user can open,
 * plus (global admins only) premium stations whose newsroom is still off.
 *
 * Query budget is fixed regardless of station count: stations with their
 * promotions, route alias and the viewer's pivot row, then one aggregate over
 * news_posts for all newsrooms.
 */
class NewsroomPortal
{
    public function __construct(
        private readonly NewsroomNavigation $navigation,
        private readonly NewsroomPresenter $presenter,
    ) {}

    /**
     * @return array{
     *     newsrooms: list<array{id: int, name: string, logo_url: string|null, role_label: string|null, pending_count: int|null, published_count: int, last_published_at: string|null, public_url: string|null}>,
     *     inactive: list<array{id: int, name: string, logo_url: string|null}>
     * }
     */
    public function build(User $user): array
    {
        $stations = $this->navigation->premiumStations($user, with: [
            'routeAlias',
            'teamMembers' => fn (BelongsToMany $query) => $query->where('users.id', $user->id),
        ]);

        [$available, $inactive] = $stations->partition(fn (RadioStation $station): bool => NewsroomSettings::isAvailable($station));

        $stats = $this->postStats($available->modelKeys());

        $newsrooms = [];
        foreach ($available as $station) {
            $row = $stats[$station->id] ?? null;
            $lastPublished = $row?->last_published_at;
            $role = $station->newsroomRoleFor($user);

            $newsrooms[] = [
                ...$this->presenter->station($station),
                'role_label' => $role?->label(),
                'pending_count' => NewsroomPresenter::managesAllPosts($station, $user, $role) ? (int) ($row->pending_count ?? 0) : null,
                'published_count' => (int) ($row->published_count ?? 0),
                'last_published_at' => $lastPublished !== null ? Carbon::parse($lastPublished)->toIso8601String() : null,
                'public_url' => $this->presenter->isPubliclyReachable($station) ? $this->presenter->publicBaseUrl($station) : null,
            ];
        }

        $inactiveCards = [];
        if (NewsroomNavigation::isGlobalAdmin($user)) {
            foreach ($inactive as $station) {
                $inactiveCards[] = $this->presenter->station($station);
            }
        }

        return ['newsrooms' => $newsrooms, 'inactive' => $inactiveCards];
    }

    /**
     * Pending, published and last-published per station, in one query.
     *
     * @param  array<int, int>  $stationIds
     * @return array<int, object{pending_count: int|string|null, published_count: int|string|null, last_published_at: string|null}>
     */
    private function postStats(array $stationIds): array
    {
        if ($stationIds === []) {
            return [];
        }

        $pending = NewsPostStatus::Pending->value;
        $published = NewsPostStatus::Published->value;

        /** @var array<int, object{pending_count: int|string|null, published_count: int|string|null, last_published_at: string|null}> */
        return NewsPost::query()
            ->whereIn('station_id', $stationIds)
            ->select('station_id')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS pending_count', [$pending])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS published_count', [$published])
            ->selectRaw('MAX(CASE WHEN status = ? THEN published_at END) AS last_published_at', [$published])
            ->groupBy('station_id')
            ->toBase()
            ->get()
            ->keyBy('station_id')
            ->all();
    }
}
