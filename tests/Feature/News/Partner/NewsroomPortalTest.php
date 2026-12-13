<?php

namespace Tests\Feature\News\Partner;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\News\Enums\NewsroomRole;
use Modules\News\Models\NewsPost;
use Tests\Feature\News\Partner\Concerns\ActsInNewsroom;
use Tests\TestCase;

class NewsroomPortalTest extends TestCase
{
    use ActsInNewsroom;
    use RefreshDatabase;

    public function test_members_of_several_newsrooms_get_the_portal_with_role_aware_stats(): void
    {
        $alpha = $this->createStation(['name' => 'Alpha FM']);
        $beta = $this->createStation(['name' => 'Beta FM']);
        $user = User::factory()->create();
        $alpha->teamMembers()->attach($user->id, ['role' => 'staff', 'newsroom_role' => NewsroomRole::Editor->value]);
        $beta->teamMembers()->attach($user->id, ['role' => 'staff', 'newsroom_role' => NewsroomRole::Author->value]);

        NewsPost::factory()->count(2)->pending()->create(['station_id' => $alpha->id]);
        NewsPost::factory()->published()->create(['station_id' => $alpha->id, 'published_at' => '2026-11-01 08:00:00']);
        NewsPost::factory()->published()->create(['station_id' => $alpha->id, 'published_at' => '2026-12-01 09:30:00']);
        NewsPost::factory()->trashed()->create(['station_id' => $alpha->id]);
        NewsPost::factory()->pending()->create(['station_id' => $beta->id]);

        $this->actingAs($user)
            ->get(route('partner.news.home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('partner/news/Portal')
                ->has('newsrooms', 2)
                ->where('newsrooms.0.name', 'Alpha FM')
                ->where('newsrooms.0.role_label', NewsroomRole::Editor->label())
                ->where('newsrooms.0.pending_count', 2)
                ->where('newsrooms.0.published_count', 2)
                ->where('newsrooms.0.last_published_at', '2026-12-01T09:30:00+07:00')
                ->where('newsrooms.1.name', 'Beta FM')
                ->where('newsrooms.1.role_label', NewsroomRole::Author->label())
                ->where('newsrooms.1.pending_count', null)
                ->where('newsrooms.1.published_count', 0)
                ->where('newsrooms.1.last_published_at', null)
                ->where('inactive', []));
    }

    public function test_admins_also_see_premium_stations_whose_newsroom_is_off(): void
    {
        $active = $this->createStation(['name' => 'Active FM']);
        $off = $this->createStation(['name' => 'Off FM'], newsroomEnabled: false);
        $this->createStation(['name' => 'Free FM'], premium: false, newsroomEnabled: false);

        $this->actingAs($this->actor('admin', $active))
            ->get(route('partner.news.home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('partner/news/Portal')
                ->has('newsrooms', 1)
                ->where('newsrooms.0.id', $active->id)
                ->where('newsrooms.0.pending_count', 0)
                ->has('inactive', 1)
                ->where('inactive.0.id', $off->id));
    }

    public function test_owners_of_a_station_with_the_newsroom_off_are_not_shown_the_portal(): void
    {
        $active = $this->newsroomStation();
        $owner = $active->owner;
        $this->createStation(['name' => 'Own Off FM', 'user_id' => $owner->id], newsroomEnabled: false);

        $this->actingAs($owner)
            ->get(route('partner.news.home'))
            ->assertRedirect(route('partner.news.dashboard', $active));
    }

    public function test_admins_without_any_premium_station_are_forbidden(): void
    {
        $free = $this->createStation(premium: false, newsroomEnabled: false);

        $this->actingAs($this->actor('admin', $free))
            ->get(route('partner.news.home'))
            ->assertForbidden();
    }

    public function test_portal_query_count_does_not_grow_with_newsrooms(): void
    {
        $admin = $this->actor('admin', $this->createStation());
        $this->actingAs($admin)->get(route('partner.news.home')); // warm the settings cache

        $this->assertSame($this->portalQueryCount($admin), $this->portalQueryCount($admin, extraStations: 4));
    }

    private function portalQueryCount(User $admin, int $extraStations = 0): int
    {
        for ($i = 0; $i < $extraStations; $i++) {
            $station = $this->createStation(newsroomEnabled: $i % 2 === 0);
            NewsPost::factory()->published()->create(['station_id' => $station->id]);
        }
        $this->createStation(newsroomEnabled: false);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($admin)->get(route('partner.news.home'))->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }
}
