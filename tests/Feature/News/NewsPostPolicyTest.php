<?php

namespace Tests\Feature\News;

use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\News\Enums\NewsPostStatus;
use Modules\News\Enums\NewsroomRole;
use Modules\News\Models\NewsPost;
use Modules\Radio\Models\RadioStation;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\News\Concerns\CreatesNewsroomStations;
use Tests\TestCase;

class NewsPostPolicyTest extends TestCase
{
    use CreatesNewsroomStations;
    use RefreshDatabase;

    private const ABILITIES = ['view', 'update', 'publish', 'submitForReview', 'delete', 'restore', 'forceDelete'];

    /**
     * Expected abilities per [role, own post?]: ability => list of statuses
     * where it is allowed ('*' = every status).
     *
     * @return array<string, array<string, list<string>>>
     */
    private static function matrix(): array
    {
        $all = ['*'];
        $unpublished = ['draft', 'pending'];

        $managerRights = [
            'view' => $all, 'update' => $all, 'publish' => $all, 'submitForReview' => $unpublished,
            'delete' => $all, 'restore' => ['trash'], 'forceDelete' => $all,
        ];

        return [
            'owner|own' => $managerRights,
            'owner|other' => $managerRights,
            'editor|own' => $managerRights,
            'editor|other' => $managerRights,
            'author|own' => [
                'view' => $all, 'update' => $all, 'publish' => $all, 'submitForReview' => $unpublished,
                'delete' => $all, 'restore' => ['trash'], 'forceDelete' => [],
            ],
            'author|other' => [
                'view' => $all, 'update' => [], 'publish' => [], 'submitForReview' => [],
                'delete' => [], 'restore' => [], 'forceDelete' => [],
            ],
            'contributor|own' => [
                'view' => $all, 'update' => $unpublished, 'publish' => [], 'submitForReview' => $unpublished,
                'delete' => $unpublished, 'restore' => [], 'forceDelete' => [],
            ],
            'contributor|other' => [
                'view' => $all, 'update' => [], 'publish' => [], 'submitForReview' => [],
                'delete' => [], 'restore' => [], 'forceDelete' => [],
            ],
            'none|other' => [
                'view' => [], 'update' => [], 'publish' => [], 'submitForReview' => [],
                'delete' => [], 'restore' => [], 'forceDelete' => [],
            ],
        ];
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function roleProvider(): iterable
    {
        foreach (array_keys(self::matrix()) as $key) {
            [$role, $ownership] = explode('|', $key);

            yield $key => [$role, $ownership === 'own'];
        }
    }

    #[DataProvider('roleProvider')]
    public function test_post_abilities_follow_the_role_matrix(string $role, bool $ownPost): void
    {
        $station = $this->createStation();
        $user = $role === 'none'
            ? User::factory()->create()
            : $this->createMember($station, NewsroomRole::from($role));
        $otherAuthor = $this->createMember($station, NewsroomRole::Author);
        $expected = self::matrix()[$role.'|'.($ownPost ? 'own' : 'other')];

        foreach (NewsPostStatus::cases() as $status) {
            $post = NewsPost::factory()->create([
                'station_id' => $station->id,
                'author_id' => $ownPost ? $user->id : $otherAuthor->id,
                'status' => $status,
            ]);

            foreach (self::ABILITIES as $ability) {
                $allowed = $expected[$ability] === ['*'] || in_array($status->value, $expected[$ability], true);

                $this->assertSame(
                    $allowed,
                    $user->can($ability, $post),
                    "{$role} ".($ownPost ? 'own' : 'other')." {$status->value} post: {$ability}",
                );
            }
        }
    }

    public function test_station_owner_column_counts_as_newsroom_owner(): void
    {
        $owner = User::factory()->create();
        $station = $this->createStation(['user_id' => $owner->id]);
        $post = NewsPost::factory()->published()->create(['station_id' => $station->id]);

        $this->assertSame(NewsroomRole::Owner, $station->newsroomRoleFor($owner));
        $this->assertTrue($owner->can('publish', $post));
        $this->assertTrue($owner->can('forceDelete', $post));
        $this->assertTrue($owner->can('news.manage-team', $station));
    }

    public function test_global_admins_can_do_everything(): void
    {
        $station = $this->createStation();
        $post = NewsPost::factory()->published()->create(['station_id' => $station->id]);

        foreach ([UserRole::Admin, UserRole::SuperAdmin] as $globalRole) {
            $admin = User::factory()->create(['role' => $globalRole]);

            foreach (self::ABILITIES as $ability) {
                $this->assertTrue($admin->can($ability, $post), "{$globalRole->value}: {$ability}");
            }

            $this->assertTrue($admin->can('create', [NewsPost::class, $station]));
            $this->assertTrue($admin->can('news.manage-team', $station));
            $this->assertTrue($admin->can('news.manage-categories', $station));
        }
    }

    public function test_global_editor_role_grants_no_newsroom_rights(): void
    {
        $station = $this->createStation();
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $post = NewsPost::factory()->create(['station_id' => $station->id]);

        $this->assertFalse($editor->can('view', $post));
        $this->assertFalse($editor->can('create', [NewsPost::class, $station]));
    }

    public function test_station_level_abilities_per_role(): void
    {
        $station = $this->createStation();

        $expectations = [
            // role => [create/viewAny, manage-categories, manage-team]
            'owner' => [true, true, true],
            'editor' => [true, true, false],
            'author' => [true, false, false],
            'contributor' => [true, false, false],
        ];

        foreach ($expectations as $role => [$canCreate, $canManageCategories, $canManageTeam]) {
            $user = $this->createMember($station, NewsroomRole::from($role));

            $this->assertSame($canCreate, $user->can('create', [NewsPost::class, $station]), "{$role}: create");
            $this->assertSame($canCreate, $user->can('viewAny', [NewsPost::class, $station]), "{$role}: viewAny");
            $this->assertSame($canManageCategories, $user->can('news.manage-categories', $station), "{$role}: categories");
            $this->assertSame($canManageTeam, $user->can('news.manage-team', $station), "{$role}: team");
        }

        $outsider = User::factory()->create();
        $this->assertFalse($outsider->can('create', [NewsPost::class, $station]));
    }

    public function test_roles_do_not_leak_across_stations(): void
    {
        $station = $this->createStation();
        $otherStation = $this->createStation();
        $editor = $this->createMember($station, NewsroomRole::Editor);
        $post = NewsPost::factory()->create(['station_id' => $otherStation->id]);

        $this->assertFalse($editor->can('update', $post));
        $this->assertFalse($editor->can('create', [NewsPost::class, $otherStation]));
    }

    public function test_news_access_gate_requires_an_available_newsroom(): void
    {
        $available = $this->createStation();
        $notPremium = $this->createStation(premium: false);
        $disabled = $this->createStation(newsroomEnabled: false);

        $user = User::factory()->create();

        foreach ([$available, $notPremium, $disabled] as $station) {
            /** @var RadioStation $station */
            $station->newsroomMembers()->attach($user->id, ['newsroom_role' => NewsroomRole::Author->value]);
        }

        $this->assertTrue($user->can('news.access', $available));
        $this->assertFalse($user->can('news.access', $notPremium));
        $this->assertFalse($user->can('news.access', $disabled));
        $this->assertFalse(User::factory()->create()->can('news.access', $available));
        $this->assertTrue(User::factory()->create(['role' => UserRole::Admin])->can('news.access', $notPremium));
    }
}
