<?php

namespace Tests\Feature\News\Partner;

use App\Models\User;
use App\UserRole;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\News\Enums\NewsPostStatus;
use Modules\News\Models\NewsPost;
use Modules\News\Services\NewsroomSettings;
use Tests\Feature\News\Partner\Concerns\ActsInNewsroom;
use Tests\TestCase;

/**
 * Partner read-only settings, the admin "Newsroom" panel and the
 * scheduled-publish command.
 */
class NewsroomSettingsTest extends TestCase
{
    use ActsInNewsroom;
    use RefreshDatabase;

    public function test_partner_settings_show_the_public_urls_read_only(): void
    {
        $station = $this->newsroomStation();

        $this->actingAs($this->actor('contributor', $station))
            ->get(route('partner.news.settings', $station))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('partner/news/Settings')
                ->where('settings.enabled', true)
                ->where('settings.path', 'berita')
                ->where('settings.public_url', url($station->slug.'/berita'))
                ->where('settings.rss_url', url($station->slug.'/berita/rss.xml'))
            );
    }

    public function test_admin_enables_the_newsroom_and_sets_the_path_for_a_premium_station(): void
    {
        $station = $this->newsroomStation(enabled: false);
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);

        $this->actingAs($admin)
            ->put(route('admin.news.stations.newsroom.update', $station), ['enabled' => true, 'path' => 'kabar'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $settings = NewsroomSettings::forStation($station->fresh());
        $this->assertTrue($settings->enabled);
        $this->assertSame('kabar', $settings->path);
    }

    public function test_admin_panel_refuses_non_premium_stations_and_bad_paths(): void
    {
        $basic = $this->newsroomStation(premium: false, enabled: false);
        $premium = $this->newsroomStation(enabled: false);
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        $this->actingAs($admin);

        $this->put(route('admin.news.stations.newsroom.update', $basic), ['enabled' => true, 'path' => 'berita'])
            ->assertSessionHasErrors('enabled');
        $this->assertFalse(NewsroomSettings::forStation($basic->fresh())->enabled);

        $this->put(route('admin.news.stations.newsroom.update', $premium), ['enabled' => true, 'path' => 'Berita Kota!'])
            ->assertSessionHasErrors('path');
        $this->assertFalse(NewsroomSettings::forStation($premium->fresh())->enabled);
    }

    public function test_admin_panel_is_not_available_to_station_owners_or_radio_managers(): void
    {
        $station = $this->newsroomStation(enabled: false);
        $owner = $this->actor('owner', $station);
        $owner->forceFill(['role' => UserRole::RadioManager->value])->save();

        $this->actingAs($owner)
            ->put(route('admin.news.stations.newsroom.update', $station), ['enabled' => true, 'path' => 'berita'])
            ->assertForbidden();

        $this->actingAs($this->actor('none', $station))
            ->put(route('admin.news.stations.newsroom.update', $station), ['enabled' => true])
            ->assertForbidden();
    }

    public function test_scheduled_posts_are_published_when_due(): void
    {
        $station = $this->newsroomStation();
        $due = NewsPost::factory()->scheduled()->create(['station_id' => $station->id, 'published_at' => now()->subMinute()]);
        $future = NewsPost::factory()->scheduled()->create(['station_id' => $station->id, 'published_at' => now()->addHour()]);
        $draft = NewsPost::factory()->create(['station_id' => $station->id, 'published_at' => now()->subDay()]);

        $this->artisan('news:publish-scheduled')->assertSuccessful();

        $this->assertSame(NewsPostStatus::Published, $due->fresh()->status);
        $this->assertSame(NewsPostStatus::Scheduled, $future->fresh()->status);
        $this->assertSame(NewsPostStatus::Draft, $draft->fresh()->status);
    }

    public function test_publish_command_is_scheduled_every_minute(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn (Event $event): bool => str_contains((string) $event->command, 'news:publish-scheduled'));

        $this->assertNotNull($event, 'news:publish-scheduled is not scheduled.');
        $this->assertSame('* * * * *', $event->expression);
    }
}
