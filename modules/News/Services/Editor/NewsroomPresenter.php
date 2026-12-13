<?php

namespace Modules\News\Services\Editor;

use App\Models\User;
use App\UserRole;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\News\Enums\NewsPostStatus;
use Modules\News\Enums\NewsroomRole;
use Modules\News\Models\NewsCategory;
use Modules\News\Models\NewsPost;
use Modules\News\Services\NewsroomSettings;
use Modules\News\Services\NewsroomStationResolver;
use Modules\Radio\Models\RadioStation;

/**
 * Builds the Inertia props shared by the partner newsroom screens, so every
 * controller sends the same station / post / category shapes.
 */
class NewsroomPresenter
{
    public function __construct(private readonly NewsroomStationResolver $resolver) {}

    /**
     * @return array{id: int, name: string, logo_url: string|null}
     */
    public function station(RadioStation $station): array
    {
        return [
            'id' => $station->id,
            'name' => $station->name,
            'logo_url' => $station->logo_url,
        ];
    }

    /**
     * The viewer's newsroom role and station-level abilities.
     *
     * @return array{role: string|null, role_label: string|null, can_manage_categories: bool, can_manage_team: bool, can_manage_all_posts: bool}
     */
    public function viewer(RadioStation $station, User $user): array
    {
        $role = $station->newsroomRoleFor($user);

        return [
            'role' => $role?->value,
            'role_label' => $role?->label(),
            'can_manage_categories' => Gate::forUser($user)->allows('news.manage-categories', $station),
            'can_manage_team' => Gate::forUser($user)->allows('news.manage-team', $station),
            'can_manage_all_posts' => self::managesAllPosts($station, $user),
        ];
    }

    /**
     * Owner, editor or global admin: may manage every post of the station,
     * including the "Berita Unggulan" flag. Pass `$role` when the caller has
     * already resolved it, to skip resolving it again.
     */
    public static function managesAllPosts(RadioStation $station, User $user, ?NewsroomRole $role = null): bool
    {
        if (in_array($user->role, [UserRole::SuperAdmin, UserRole::Admin], true)) {
            return true;
        }

        return ($role ?? $station->newsroomRoleFor($user))?->canManageAllPosts() ?? false;
    }

    /**
     * Number of posts per status, plus "all" (every status except the trash).
     * Used by the post list tabs and the newsroom dashboard.
     *
     * @return array<string, int>
     */
    public function statusCounts(RadioStation $station): array
    {
        $byStatus = NewsPost::query()
            ->forStation($station)
            ->select('status', DB::raw('count(*) as aggregate'))
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $counts = ['all' => 0];
        foreach (NewsPostStatus::cases() as $case) {
            $counts[$case->value] = (int) ($byStatus[$case->value] ?? 0);

            if ($case !== NewsPostStatus::Trash) {
                $counts['all'] += $counts[$case->value];
            }
        }

        return $counts;
    }

    /**
     * Public newsroom base URL, e.g. https://xlocal.id/usmjaya/berita. Built
     * from the resolver's route parameters so it always matches the public
     * routes, without depending on their route names.
     */
    public function publicBaseUrl(RadioStation $station): string
    {
        $parameters = $this->resolver->routeParameters($station);

        return url($parameters['newsroomStation'].'/'.$parameters['newsPath']);
    }

    /**
     * Whether readers can reach the station's newsroom at all right now.
     */
    public function isPubliclyReachable(RadioStation $station): bool
    {
        return NewsroomSettings::isAvailable($station)
            && $station->status === 'published'
            && $station->visibility === 'public';
    }

    /**
     * Public article URL, or null while the post is not live.
     */
    public function publicPostUrl(RadioStation $station, NewsPost $post): ?string
    {
        if ($post->status !== NewsPostStatus::Published || ! $this->isPubliclyReachable($station)) {
            return null;
        }

        return $this->publicBaseUrl($station).'/'.$post->slug;
    }

    /**
     * Categories in tree order (parents first, children indented by depth).
     *
     * @return list<array{id: int, name: string, slug: string, parent_id: int|null, depth: int, posts_count: int}>
     */
    public function categoryTree(RadioStation $station, bool $withCounts = false): array
    {
        $query = NewsCategory::query()
            ->where('station_id', $station->id)
            ->orderBy('sort')
            ->orderBy('name');

        if ($withCounts) {
            $query->withCount('posts');
        }

        $byParent = [];

        foreach ($query->get() as $category) {
            $byParent[$category->parent_id ?? 0][] = $category;
        }

        $tree = [];
        $walk = function (int $parentId, int $depth) use (&$walk, &$tree, $byParent): void {
            foreach ($byParent[$parentId] ?? [] as $category) {
                $tree[] = [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'parent_id' => $category->parent_id,
                    'depth' => $depth,
                    'posts_count' => (int) ($category->posts_count ?? 0),
                ];

                if ($depth < 10) {
                    $walk($category->id, $depth + 1);
                }
            }
        };
        $walk(0, 0);

        return $tree;
    }

    /**
     * Labels for every newsroom role, for selectors and badges.
     *
     * @return list<array{value: string, label: string}>
     */
    public function roleOptions(): array
    {
        $options = [];

        foreach (NewsroomRole::cases() as $role) {
            $options[] = ['value' => $role->value, 'label' => $role->label()];
        }

        return $options;
    }
}
