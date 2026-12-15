<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Support\ListReturnUrl;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\News\Enums\NewsPostStatus;
use Modules\News\Models\NewsPost;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Models\RadioStationPromotion;
use Tests\TestCase;

class ListReturnUrlTest extends TestCase
{
    use RefreshDatabase;

    public function test_helper_preserves_safe_relative_url_and_rejects_protocol_relative(): void
    {
        $request = Request::create('/admin/users?page=2&search=alice', 'GET');
        $request->setLaravelSession(app('session.store'));

        $this->assertSame('/fallback', ListReturnUrl::resolve($request, 'users', '/fallback'));

        ListReturnUrl::remember($request, 'users');
        $this->assertSame('/admin/users?page=2&search=alice', ListReturnUrl::resolve($request, 'users', '/fallback'));

        $request->session()->put('list_return_url.evil', '//evil.com/phish');
        $this->assertSame('/fallback', ListReturnUrl::resolve($request, 'evil', '/fallback'));
    }

    public function test_users_edit_and_update_preserve_pagination_and_search(): void
    {
        $admin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $target = User::factory()->create(['name' => 'Alice Radio', 'role' => UserRole::User]);

        $this->actingAs($admin)
            ->get('/admin/users?page=2&search=alice')
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('admin.users.edit', $target))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/users/Edit')
                ->where('backUrl', '/admin/users?page=2&search=alice')
            );

        $this->actingAs($admin)
            ->put(route('admin.users.update', $target), [
                'name' => 'Alice Updated',
                'email' => $target->email,
                'role' => UserRole::User->value,
            ])
            ->assertRedirect('/admin/users?page=2&search=alice');
    }

    public function test_radio_stations_edit_and_destroy_preserve_pagination_and_search(): void
    {
        $admin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $station = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Test FM',
            'slug' => 'test-fm-return-url',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://example.com/stream.mp3',
            'country' => 'Indonesia',
            'genre' => 'Pop',
        ]);

        $this->actingAs($admin)
            ->get('/admin/radio/stations?page=2&search=test')
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('admin.radio.stations.edit', $station->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('radio/Edit')
                ->where('backUrl', '/admin/radio/stations?page=2&search=test')
            );

        $this->actingAs($admin)
            ->delete(route('admin.radio.stations.destroy', $station->id))
            ->assertRedirect('/admin/radio/stations?page=2&search=test');
    }

    public function test_newsroom_post_editor_preserves_pagination_and_status_filter(): void
    {
        $admin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $station = RadioStation::create([
            'provider' => 'manual',
            'name' => 'News FM',
            'slug' => 'news-fm-return-url',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://example.com/stream.mp3',
            'country' => 'Indonesia',
            'genre' => 'Pop',
            'settings_json' => [
                'newsroom' => ['enabled' => true, 'path' => 'news'],
            ],
        ]);
        RadioStationPromotion::create([
            'station_id' => $station->id,
            'type' => 'premium',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
        ]);
        $post = NewsPost::create([
            'station_id' => $station->id,
            'author_id' => $admin->id,
            'title' => 'Draft Story',
            'slug' => 'draft-story',
            'body' => 'Body',
            'status' => NewsPostStatus::Draft,
        ]);

        $expectedIndexUrl = route('partner.news.posts.index', [
            'newsStation' => $station->id,
            'page' => 2,
            'status' => 'draft',
        ], false);

        $this->actingAs($admin)
            ->get($expectedIndexUrl)
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('partner.news.posts.edit', ['newsStation' => $station->id, 'newsPost' => $post->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('partner/news/posts/Editor')
                ->where('backUrl', $expectedIndexUrl)
            );
    }
}
