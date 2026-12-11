<?php

namespace Tests\Feature\News\Partner;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\News\Enums\NewsPostStatus;
use Modules\News\Models\NewsCategory;
use Modules\News\Models\NewsPost;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\News\Partner\Concerns\ActsInNewsroom;
use Tests\TestCase;

class NewsPostEditorTest extends TestCase
{
    use ActsInNewsroom;
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Jalan Rusak di Ungaran',
            'body' => '<p>Isi berita.</p>',
            'excerpt' => '',
            'slug' => '',
            'featured_image_url' => '',
            'is_featured' => false,
            'category_ids' => [],
            'tags' => [],
            'published_at' => '',
            'intent' => 'draft',
        ], $overrides);
    }

    #[DataProvider('memberRoles')]
    public function test_every_member_can_open_the_add_new_screen(string $role): void
    {
        $station = $this->newsroomStation();

        $this->actingAs($this->actor($role, $station))
            ->get(route('partner.news.posts.create', $station))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('partner/news/posts/Editor')
                ->where('post', null)
                ->where('can.publish', $role !== 'contributor')
            );
    }

    public function test_non_members_cannot_open_or_save(): void
    {
        $station = $this->newsroomStation();
        $outsider = $this->actor('none', $station);

        $this->actingAs($outsider)->get(route('partner.news.posts.create', $station))->assertForbidden();
        $this->actingAs($outsider)->post(route('partner.news.posts.store', $station), $this->payload())->assertForbidden();
        $this->assertSame(0, NewsPost::query()->count());
    }

    public function test_save_draft_creates_a_draft_owned_by_the_writer(): void
    {
        $station = $this->newsroomStation();
        $author = $this->actor('author', $station);
        $category = NewsCategory::factory()->create(['station_id' => $station->id]);

        $response = $this->actingAs($author)->post(route('partner.news.posts.store', $station), $this->payload([
            'category_ids' => [$category->id],
            'tags' => ['Banjir', 'Semarang', 'banjir'],
        ]));

        $post = NewsPost::query()->sole();
        $response->assertRedirect(route('partner.news.posts.edit', [$station, $post]));
        $this->assertSame(NewsPostStatus::Draft, $post->status);
        $this->assertSame($author->id, $post->author_id);
        $this->assertSame('jalan-rusak-di-ungaran', $post->slug);
        $this->assertNull($post->published_at);
        $this->assertEqualsCanonicalizing([$category->id], $post->categories()->pluck('news_categories.id')->all());
        $this->assertEqualsCanonicalizing(['Banjir', 'Semarang'], $post->tags()->pluck('name')->all());
    }

    public function test_contributor_submits_for_review_but_cannot_publish(): void
    {
        $station = $this->newsroomStation();
        $contributor = $this->actor('contributor', $station);

        $this->actingAs($contributor)
            ->post(route('partner.news.posts.store', $station), $this->payload(['intent' => 'publish']))
            ->assertForbidden();
        $this->assertSame(0, NewsPost::query()->count());

        $this->post(route('partner.news.posts.store', $station), $this->payload(['intent' => 'submit']))->assertRedirect();
        $post = NewsPost::query()->sole();
        $this->assertSame(NewsPostStatus::Pending, $post->status);

        // Simpan Draf on a pending post keeps it in the review queue.
        $this->put(route('partner.news.posts.update', [$station, $post]), $this->payload(['intent' => 'draft']))->assertRedirect();
        $this->assertSame(NewsPostStatus::Pending, $post->fresh()->status);
    }

    public function test_editor_publishes_a_pending_post_from_a_contributor(): void
    {
        $station = $this->newsroomStation();
        $contributor = $this->actor('contributor', $station);
        $post = NewsPost::factory()->pending()->create(['station_id' => $station->id, 'author_id' => $contributor->id]);

        Carbon::setTestNow('2026-12-12 09:00:00');

        $this->actingAs($this->actor('editor', $station))
            ->put(route('partner.news.posts.update', [$station, $post]), $this->payload(['intent' => 'publish']))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $post->refresh();
        $this->assertSame(NewsPostStatus::Published, $post->status);
        $this->assertSame('2026-12-12 09:00:00', $post->published_at?->format('Y-m-d H:i:s'));
        $this->assertSame($contributor->id, $post->author_id);
    }

    public function test_future_publish_date_schedules_the_post(): void
    {
        Carbon::setTestNow('2026-12-12 09:00:00');
        $station = $this->newsroomStation();

        $this->actingAs($this->actor('author', $station))
            ->post(route('partner.news.posts.store', $station), $this->payload([
                'intent' => 'publish',
                'published_at' => '2026-12-13T07:30',
            ]))
            ->assertRedirect();

        $post = NewsPost::query()->sole();
        $this->assertSame(NewsPostStatus::Scheduled, $post->status);
        $this->assertSame('2026-12-13 07:30:00', $post->published_at?->format('Y-m-d H:i:s'));
    }

    public function test_publish_requires_a_title(): void
    {
        $station = $this->newsroomStation();

        $this->actingAs($this->actor('editor', $station))
            ->post(route('partner.news.posts.store', $station), $this->payload(['title' => '', 'intent' => 'publish']))
            ->assertSessionHasErrors('title');
    }

    public function test_contributor_cannot_edit_own_post_once_published_or_others_posts(): void
    {
        $station = $this->newsroomStation();
        $contributor = $this->actor('contributor', $station);
        $published = NewsPost::factory()->published()->create(['station_id' => $station->id, 'author_id' => $contributor->id]);
        $foreign = NewsPost::factory()->create(['station_id' => $station->id]);

        $this->actingAs($contributor);
        $this->put(route('partner.news.posts.update', [$station, $published]), $this->payload(['intent' => 'submit']))->assertForbidden();
        $this->put(route('partner.news.posts.update', [$station, $foreign]), $this->payload())->assertForbidden();

        // They may still open it read-only, like WordPress.
        $this->get(route('partner.news.posts.edit', [$station, $published]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('can.update', false));
    }

    public function test_author_updates_own_published_post_and_keeps_slug_and_date(): void
    {
        $station = $this->newsroomStation();
        $author = $this->actor('author', $station);
        $post = NewsPost::factory()->published()->create([
            'station_id' => $station->id,
            'author_id' => $author->id,
            'slug' => 'judul-lama',
            'published_at' => '2026-12-01 08:00:00',
        ]);

        $this->actingAs($author)
            ->put(route('partner.news.posts.update', [$station, $post]), $this->payload(['title' => 'Judul Baru', 'intent' => 'publish']))
            ->assertRedirect();

        $post->refresh();
        $this->assertSame('Judul Baru', $post->title);
        $this->assertSame('judul-lama', $post->slug);
        $this->assertSame(NewsPostStatus::Published, $post->status);
        $this->assertSame('2026-12-01 08:00:00', $post->published_at?->format('Y-m-d H:i:s'));
    }

    public function test_edited_slug_is_used_and_kept_unique(): void
    {
        $station = $this->newsroomStation();
        NewsPost::factory()->create(['station_id' => $station->id, 'slug' => 'berita-khusus']);

        $this->actingAs($this->actor('editor', $station))
            ->post(route('partner.news.posts.store', $station), $this->payload(['slug' => 'Berita Khusus']))
            ->assertRedirect();

        $this->assertSame('berita-khusus-2', NewsPost::query()->latest('id')->first()?->slug);
    }

    public function test_only_owner_and_editor_can_set_the_featured_flag(): void
    {
        $station = $this->newsroomStation();

        $this->actingAs($this->actor('author', $station))
            ->post(route('partner.news.posts.store', $station), $this->payload(['is_featured' => true]));
        $this->assertFalse(NewsPost::query()->latest('id')->first()?->is_featured);

        $this->actingAs($this->actor('editor', $station))
            ->post(route('partner.news.posts.store', $station), $this->payload(['is_featured' => true]));
        $this->assertTrue(NewsPost::query()->latest('id')->first()?->is_featured);
    }

    public function test_body_is_sanitized_and_alignment_survives(): void
    {
        $station = $this->newsroomStation();

        $this->actingAs($this->actor('editor', $station))
            ->post(route('partner.news.posts.store', $station), $this->payload([
                'body' => '<p style="text-align: center; color: red">Tengah</p><script>alert(1)</script><span style="font-family:Arial">Word</span>',
            ]));

        $body = NewsPost::query()->sole()->body;
        $this->assertStringContainsString('<p style="text-align: center">Tengah</p>', $body);
        $this->assertStringNotContainsString('script', $body);
        $this->assertStringNotContainsString('Arial', $body);
    }

    public function test_categories_from_another_station_are_rejected(): void
    {
        $station = $this->newsroomStation();
        $foreignCategory = NewsCategory::factory()->create();

        $this->actingAs($this->actor('editor', $station))
            ->post(route('partner.news.posts.store', $station), $this->payload(['category_ids' => [$foreignCategory->id]]))
            ->assertSessionHasErrors('category_ids.0');
    }

    public function test_posts_of_another_station_are_not_reachable_through_this_station(): void
    {
        $station = $this->newsroomStation();
        $other = $this->newsroomStation();
        $foreignPost = NewsPost::factory()->create(['station_id' => $other->id]);

        $this->actingAs($this->actor('owner', $station))
            ->get(route('partner.news.posts.edit', [$station, $foreignPost]))
            ->assertNotFound();
    }

    public function test_switching_a_published_post_to_draft_requires_publish_rights(): void
    {
        $station = $this->newsroomStation();
        $post = NewsPost::factory()->published()->create(['station_id' => $station->id]);

        $this->actingAs($this->actor('editor', $station))
            ->put(route('partner.news.posts.update', [$station, $post]), $this->payload(['intent' => 'draft']))
            ->assertRedirect();

        $this->assertSame(NewsPostStatus::Draft, $post->fresh()->status);
    }

    public function test_preview_shows_drafts_to_members_only(): void
    {
        $station = $this->newsroomStation();
        $post = NewsPost::factory()->create(['station_id' => $station->id, 'title' => 'Rahasia']);

        $this->actingAs($this->actor('contributor', $station))
            ->get(route('partner.news.posts.preview', [$station, $post]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('partner/news/posts/Preview')
                ->where('post.title', 'Rahasia')
            );

        $this->actingAs($this->actor('none', $station))
            ->get(route('partner.news.posts.preview', [$station, $post]))
            ->assertForbidden();
    }

    public function test_trashed_posts_redirect_back_to_the_trash_list(): void
    {
        $station = $this->newsroomStation();
        $post = NewsPost::factory()->trashed()->create(['station_id' => $station->id]);

        $this->actingAs($this->actor('editor', $station))
            ->get(route('partner.news.posts.edit', [$station, $post]))
            ->assertRedirect(route('partner.news.posts.index', ['newsStation' => $station->id, 'status' => 'trash']));
    }
}
