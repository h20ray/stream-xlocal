<?php

namespace Tests\Feature\News\Partner;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\News\Models\NewsCategory;
use Modules\News\Models\NewsPost;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\News\Partner\Concerns\ActsInNewsroom;
use Tests\TestCase;

class NewsPostIndexTest extends TestCase
{
    use ActsInNewsroom;
    use RefreshDatabase;

    #[DataProvider('memberRoles')]
    public function test_members_and_global_admins_see_the_post_list(string $role): void
    {
        $station = $this->newsroomStation();
        NewsPost::factory()->published()->create(['station_id' => $station->id]);

        $this->actingAs($this->actor($role, $station))
            ->get(route('partner.news.posts.index', $station))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('partner/news/posts/Index')
                ->has('posts.data', 1)
                ->where('counts.all', 1)
            );
    }

    public function test_non_members_are_forbidden(): void
    {
        $station = $this->newsroomStation();

        $this->actingAs($this->actor('none', $station))
            ->get(route('partner.news.posts.index', $station))
            ->assertForbidden();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $station = $this->newsroomStation();

        $this->get(route('partner.news.posts.index', $station))->assertRedirect(route('login'));
    }

    public function test_members_are_forbidden_when_the_newsroom_is_disabled_or_not_premium(): void
    {
        $disabled = $this->newsroomStation(enabled: false);
        $notPremium = $this->newsroomStation(premium: false);

        $this->actingAs($this->actor('editor', $disabled))
            ->get(route('partner.news.posts.index', $disabled))
            ->assertForbidden();

        $this->actingAs($this->actor('owner', $notPremium))
            ->get(route('partner.news.posts.index', $notPremium))
            ->assertForbidden();
    }

    public function test_status_tabs_count_posts_and_all_excludes_trash(): void
    {
        $station = $this->newsroomStation();
        NewsPost::factory()->count(2)->published()->create(['station_id' => $station->id]);
        NewsPost::factory()->create(['station_id' => $station->id]);
        NewsPost::factory()->pending()->create(['station_id' => $station->id]);
        NewsPost::factory()->scheduled()->create(['station_id' => $station->id]);
        NewsPost::factory()->trashed()->create(['station_id' => $station->id]);
        NewsPost::factory()->published()->create(); // another station

        $this->actingAs($this->actor('owner', $station))
            ->get(route('partner.news.posts.index', $station))
            ->assertInertia(fn (Assert $page) => $page
                ->where('counts.all', 5)
                ->where('counts.published', 2)
                ->where('counts.draft', 1)
                ->where('counts.pending', 1)
                ->where('counts.scheduled', 1)
                ->where('counts.trash', 1)
                ->has('posts.data', 5)
            );

        $this->get(route('partner.news.posts.index', ['newsStation' => $station->id, 'status' => 'trash']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('posts.data', 1)
                ->where('posts.data.0.can.restore', true)
                ->where('posts.data.0.can.force_delete', true)
            );
    }

    public function test_search_category_and_month_filters(): void
    {
        $station = $this->newsroomStation();
        $category = NewsCategory::factory()->create(['station_id' => $station->id]);
        $match = NewsPost::factory()->published()->create([
            'station_id' => $station->id,
            'title' => 'Banjir di Semarang',
            'published_at' => '2026-11-15 10:00:00',
        ]);
        $match->categories()->attach($category);
        NewsPost::factory()->published()->create([
            'station_id' => $station->id,
            'title' => 'Banjir di Kudus',
            'published_at' => '2026-10-15 10:00:00',
        ]);
        NewsPost::factory()->published()->create(['station_id' => $station->id, 'title' => 'Pasar murah']);

        $this->actingAs($this->actor('editor', $station));

        $this->get(route('partner.news.posts.index', ['newsStation' => $station->id, 'search' => 'banjir']))
            ->assertInertia(fn (Assert $page) => $page->has('posts.data', 2));

        $this->get(route('partner.news.posts.index', ['newsStation' => $station->id, 'category' => $category->id]))
            ->assertInertia(fn (Assert $page) => $page->has('posts.data', 1)->where('posts.data.0.id', $match->id));

        $this->get(route('partner.news.posts.index', ['newsStation' => $station->id, 'month' => '2026-10']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('posts.data', 1)
                ->where('posts.data.0.title', 'Banjir di Kudus')
                ->where('months', fn ($months) => collect($months)->contains('2026-11') && collect($months)->contains('2026-10'))
            );
    }

    public function test_contributors_see_all_posts_but_only_get_allowed_row_actions(): void
    {
        $station = $this->newsroomStation();
        $contributor = $this->actor('contributor', $station);
        NewsPost::factory()->create(['station_id' => $station->id, 'author_id' => $contributor->id, 'title' => 'Mine']);
        NewsPost::factory()->published()->create(['station_id' => $station->id, 'title' => 'Theirs']);

        $this->actingAs($contributor)
            ->get(route('partner.news.posts.index', $station))
            ->assertInertia(function (Assert $page): void {
                $page->has('posts.data', 2);
                $rows = collect($page->toArray()['props']['posts']['data'])->keyBy('title');

                $this->assertTrue($rows['Mine']['can']['update']);
                $this->assertTrue($rows['Mine']['can']['delete']);
                $this->assertFalse($rows['Theirs']['can']['update']);
                $this->assertFalse($rows['Theirs']['can']['delete']);
            });
    }

    public function test_entry_point_redirects_members_to_their_newsroom(): void
    {
        $station = $this->newsroomStation();
        $reporter = $this->actor('contributor', $station);

        $this->actingAs($reporter)
            ->get(route('partner.news.home'))
            ->assertRedirect(route('partner.news.dashboard', $station));

        $this->actingAs($this->actor('none', $station))
            ->get(route('partner.news.home'))
            ->assertForbidden();
    }

    public function test_entry_point_sends_global_admins_to_any_available_newsroom(): void
    {
        $station = $this->newsroomStation();

        $this->actingAs($this->actor('admin', $station))
            ->get(route('partner.news.home'))
            ->assertRedirect(route('partner.news.dashboard', $station));
    }

    public function test_global_admins_see_every_available_newsroom_regardless_of_station_count(): void
    {
        // More non-premium stations than the old 50-row cap, all sorting
        // before the newsrooms, must not push the newsrooms out of the list.
        for ($i = 0; $i < 55; $i++) {
            $this->createStation(['name' => sprintf('Aa Station %02d', $i)], premium: false, newsroomEnabled: false);
        }
        $first = $this->createStation(['name' => 'Zb Newsroom']);
        $second = $this->createStation(['name' => 'Zc Newsroom']);
        $this->createStation(['name' => 'Zd Disabled'], newsroomEnabled: false);
        $this->createStation(['name' => 'Ze Not Premium'], premium: false);
        $admin = $this->actor('admin', $first);

        $this->actingAs($admin)
            ->get(route('partner.news.posts.index', $first))
            ->assertInertia(fn (Assert $page) => $page
                ->has('newsroomStations', 2)
                ->where('newsroomStations.0.id', $first->id)
                ->where('newsroomStations.1.id', $second->id)
            );

        $this->actingAs($admin)
            ->get(route('partner.news.home'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('partner/news/Portal')
                ->has('newsrooms', 2)
            );
    }

    public function test_plain_newsroom_members_cannot_open_radio_management(): void
    {
        $station = $this->newsroomStation();

        $this->actingAs($this->actor('author', $station))
            ->get(route('partner.overview'))
            ->assertForbidden();
    }

    public function test_shared_prop_lists_the_users_newsrooms(): void
    {
        $station = $this->newsroomStation();
        $this->newsroomStation(enabled: false);
        $reporter = $this->actor('author', $station);

        $this->actingAs($reporter)
            ->get(route('partner.news.posts.index', $station))
            ->assertInertia(fn (Assert $page) => $page
                ->has('newsroomStations', 1)
                ->where('newsroomStations.0.id', $station->id)
            );
    }
}
