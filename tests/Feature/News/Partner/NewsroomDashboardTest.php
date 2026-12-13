<?php

namespace Tests\Feature\News\Partner;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\News\Models\NewsPost;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\News\Partner\Concerns\ActsInNewsroom;
use Tests\TestCase;

class NewsroomDashboardTest extends TestCase
{
    use ActsInNewsroom;
    use RefreshDatabase;

    #[DataProvider('memberRoles')]
    public function test_members_and_global_admins_see_the_dashboard(string $role): void
    {
        $station = $this->newsroomStation();

        $this->actingAs($this->actor($role, $station))
            ->get(route('partner.news.dashboard', $station))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('partner/news/Dashboard')
                ->where('station.id', $station->id)
                ->has('counts')
                ->has('my_drafts', 0)
                ->has('scheduled', 0)
                ->has('recent_published', 0)
            );
    }

    public function test_non_members_and_guests_cannot_open_the_dashboard(): void
    {
        $station = $this->newsroomStation();

        $this->actingAs($this->actor('none', $station))
            ->get(route('partner.news.dashboard', $station))
            ->assertForbidden();

        auth()->logout();

        $this->get(route('partner.news.dashboard', $station))
            ->assertRedirect(route('login'));
    }

    public function test_counts_and_lists_only_cover_this_station(): void
    {
        $station = $this->newsroomStation();
        $other = $this->newsroomStation();
        $editor = $this->actor('editor', $station);

        NewsPost::factory()->published()->count(2)->create(['station_id' => $station->id]);
        NewsPost::factory()->scheduled()->create(['station_id' => $station->id]);
        NewsPost::factory()->pending()->create(['station_id' => $station->id]);
        NewsPost::factory()->trashed()->create(['station_id' => $station->id]);
        NewsPost::factory()->create(['station_id' => $station->id, 'author_id' => $editor->id, 'title' => 'My draft']);
        NewsPost::factory()->create(['station_id' => $station->id, 'title' => 'Someone else draft']);
        NewsPost::factory()->published()->count(3)->create(['station_id' => $other->id]);

        $this->actingAs($editor)
            ->get(route('partner.news.dashboard', $station))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('counts.all', 6)
                ->where('counts.published', 2)
                ->where('counts.scheduled', 1)
                ->where('counts.pending', 1)
                ->where('counts.draft', 2)
                ->where('counts.trash', 1)
                ->has('my_drafts', 1)
                ->where('my_drafts.0.title', 'My draft')
                ->where('my_drafts.0.can_edit', true)
                ->has('pending_review', 1)
                ->has('scheduled', 1)
                ->has('recent_published', 2)
            );
    }

    public function test_total_views_and_most_read_cover_only_published_posts_of_this_station(): void
    {
        $station = $this->newsroomStation();
        $other = $this->newsroomStation();
        $editor = $this->actor('editor', $station);

        NewsPost::factory()->published()->create(['station_id' => $station->id, 'title' => 'Popular', 'view_count' => 40]);
        NewsPost::factory()->published()->create(['station_id' => $station->id, 'title' => 'Less popular', 'view_count' => 2]);
        NewsPost::factory()->published()->create(['station_id' => $station->id, 'title' => 'Unread']);
        NewsPost::factory()->trashed()->create(['station_id' => $station->id, 'view_count' => 5]);
        NewsPost::factory()->published()->create(['station_id' => $other->id, 'view_count' => 900]);

        $this->actingAs($editor)
            ->get(route('partner.news.dashboard', $station))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('total_views', 42)
                ->has('most_read', 2)
                ->where('most_read.0.title', 'Popular')
                ->where('most_read.0.view_count', 40)
                ->where('most_read.1.title', 'Less popular')
            );
    }

    public function test_authors_do_not_get_the_review_queue(): void
    {
        $station = $this->newsroomStation();
        NewsPost::factory()->pending()->create(['station_id' => $station->id]);

        $this->actingAs($this->actor('author', $station))
            ->get(route('partner.news.dashboard', $station))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('pending_review', null)
                ->where('counts.pending', 1)
            );
    }

    public function test_lists_are_capped_at_five_rows(): void
    {
        $station = $this->newsroomStation();
        NewsPost::factory()->published()->count(7)->create(['station_id' => $station->id]);

        $this->actingAs($this->actor('owner', $station))
            ->get(route('partner.news.dashboard', $station))
            ->assertInertia(fn (Assert $page) => $page
                ->has('recent_published', 5)
                ->where('counts.published', 7)
            );
    }
}
