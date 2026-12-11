<?php

namespace Tests\Feature\News\Partner;

use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\News\Enums\NewsroomRole;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\News\Partner\Concerns\ActsInNewsroom;
use Tests\TestCase;

class NewsTeamTest extends TestCase
{
    use ActsInNewsroom;
    use RefreshDatabase;

    /**
     * @return array<string, array{string, bool}>
     */
    public static function roleAccess(): array
    {
        return [
            'owner' => ['owner', true],
            'editor' => ['editor', false],
            'author' => ['author', false],
            'contributor' => ['contributor', false],
            'global admin' => ['admin', true],
        ];
    }

    #[DataProvider('roleAccess')]
    public function test_only_owner_and_global_admins_manage_the_team(string $role, bool $allowed): void
    {
        $station = $this->newsroomStation();
        $reporter = User::factory()->create();
        $this->actingAs($this->actor($role, $station));

        $this->get(route('partner.news.team.index', $station))->assertStatus($allowed ? 200 : 403);
        $this->post(route('partner.news.team.store', $station), ['email' => $reporter->email, 'role' => 'contributor'])
            ->assertStatus($allowed ? 302 : 403);

        $this->assertSame($allowed ? NewsroomRole::Contributor : null, $station->newsroomRoleFor($reporter));
    }

    public function test_invite_change_role_and_revoke(): void
    {
        $station = $this->newsroomStation();
        $reporter = User::factory()->create(['email' => 'wartawan@example.com']);
        $this->actingAs($this->actor('owner', $station));

        $this->post(route('partner.news.team.store', $station), ['email' => 'WARTAWAN@example.com', 'role' => 'author'])
            ->assertSessionHasNoErrors();
        $this->assertSame(NewsroomRole::Author, $station->newsroomRoleFor($reporter));

        $this->get(route('partner.news.team.index', $station))
            ->assertInertia(fn (Assert $page) => $page
                ->component('partner/news/Team')
                ->has('members', 2)
                ->where('members.0.is_station_owner', true)
                ->where('members.1.email', 'wartawan@example.com')
            );

        $this->put(route('partner.news.team.update', [$station, $reporter]), ['role' => 'editor'])->assertRedirect();
        $this->assertSame(NewsroomRole::Editor, $station->newsroomRoleFor($reporter));

        $this->delete(route('partner.news.team.destroy', [$station, $reporter]))->assertRedirect();
        $this->assertNull($station->newsroomRoleFor($reporter));
    }

    public function test_unknown_email_explains_how_to_register(): void
    {
        $station = $this->newsroomStation();

        $this->actingAs($this->actor('owner', $station))
            ->post(route('partner.news.team.store', $station), ['email' => 'belum@example.com', 'role' => 'contributor'])
            ->assertSessionHasErrors('email');

        $this->assertSame(0, User::query()->where('email', 'belum@example.com')->count());
    }

    public function test_station_owner_cannot_be_changed_or_removed(): void
    {
        $station = $this->newsroomStation();
        $owner = $this->actor('owner', $station);
        $admin = $this->actor('admin', $station);

        $this->actingAs($admin)
            ->post(route('partner.news.team.store', $station), ['email' => $owner->email, 'role' => 'contributor'])
            ->assertSessionHasErrors('email');
        $this->put(route('partner.news.team.update', [$station, $owner]), ['role' => 'contributor'])->assertForbidden();
        $this->delete(route('partner.news.team.destroy', [$station, $owner]))->assertForbidden();

        $this->assertSame(NewsroomRole::Owner, $station->newsroomRoleFor($owner));
    }

    public function test_owner_role_cannot_be_handed_out_and_unknown_members_404(): void
    {
        $station = $this->newsroomStation();
        $reporter = User::factory()->create();
        $stranger = User::factory()->create();
        $this->actingAs($this->actor('owner', $station));

        $this->post(route('partner.news.team.store', $station), ['email' => $reporter->email, 'role' => 'owner'])
            ->assertSessionHasErrors('role');
        $this->put(route('partner.news.team.update', [$station, $stranger]), ['role' => 'editor'])->assertNotFound();
    }

    public function test_revoking_keeps_an_existing_station_manager_row(): void
    {
        $station = $this->newsroomStation();
        $manager = User::factory()->create(['role' => UserRole::RadioManager->value]);
        $station->managers()->attach($manager->id, ['role' => 'manager']);
        $this->actingAs($this->actor('owner', $station));

        $this->post(route('partner.news.team.store', $station), ['email' => $manager->email, 'role' => 'editor'])
            ->assertSessionHasNoErrors();
        $this->assertSame(NewsroomRole::Editor, $station->newsroomRoleFor($manager));

        $this->delete(route('partner.news.team.destroy', [$station, $manager]));

        $row = DB::table('radio_station_user')->where('station_id', $station->id)->where('user_id', $manager->id)->first();
        $this->assertNotNull($row);
        $this->assertSame('manager', $row->role);
        $this->assertNull($row->newsroom_role);
    }
}
