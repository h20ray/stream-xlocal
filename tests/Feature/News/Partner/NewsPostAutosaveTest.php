<?php

namespace Tests\Feature\News\Partner;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\News\Enums\NewsPostStatus;
use Modules\News\Models\NewsPost;
use Tests\Feature\News\Partner\Concerns\ActsInNewsroom;
use Tests\TestCase;

class NewsPostAutosaveTest extends TestCase
{
    use ActsInNewsroom;
    use RefreshDatabase;

    public function test_first_autosave_creates_a_draft(): void
    {
        $station = $this->newsroomStation();
        $contributor = $this->actor('contributor', $station);

        $this->actingAs($contributor)
            ->postJson(route('partner.news.posts.autosave.store', $station), [
                'title' => 'Draf dari lapangan',
                'body' => '<p>Catatan awal</p>',
            ])
            ->assertCreated()
            ->assertJsonPath('status', 'draft')
            ->assertJsonPath('slug', 'draf-dari-lapangan');

        $post = NewsPost::query()->sole();
        $this->assertSame(NewsPostStatus::Draft, $post->status);
        $this->assertSame($contributor->id, $post->author_id);
        $this->assertNull($post->published_at);
    }

    public function test_autosave_updates_content_but_never_status_or_date(): void
    {
        $station = $this->newsroomStation();
        $editor = $this->actor('editor', $station);
        $post = NewsPost::factory()->pending()->create(['station_id' => $station->id, 'author_id' => $editor->id]);

        $this->actingAs($editor)
            ->putJson(route('partner.news.posts.autosave.update', [$station, $post]), [
                'title' => 'Judul diperbarui',
                'body' => '<p>Baru</p>',
                'intent' => 'publish',
                'status' => 'published',
                'published_at' => '2026-01-01T10:00',
            ])
            ->assertOk();

        $post->refresh();
        $this->assertSame('Judul diperbarui', $post->title);
        $this->assertSame(NewsPostStatus::Pending, $post->status);
        $this->assertNull($post->published_at);
    }

    public function test_published_and_scheduled_posts_are_never_autosaved(): void
    {
        $station = $this->newsroomStation();
        $editor = $this->actor('editor', $station);

        foreach ([NewsPost::factory()->published(), NewsPost::factory()->scheduled()] as $factory) {
            $post = $factory->create(['station_id' => $station->id, 'title' => 'Live title']);

            $this->actingAs($editor)
                ->putJson(route('partner.news.posts.autosave.update', [$station, $post]), ['title' => 'Changed'])
                ->assertStatus(409);

            $this->assertSame('Live title', $post->fresh()->title);
        }
    }

    public function test_autosave_respects_the_policy(): void
    {
        $station = $this->newsroomStation();
        $post = NewsPost::factory()->create(['station_id' => $station->id]);

        $this->actingAs($this->actor('contributor', $station))
            ->putJson(route('partner.news.posts.autosave.update', [$station, $post]), ['title' => 'Hijack'])
            ->assertForbidden();

        $this->actingAs($this->actor('none', $station))
            ->postJson(route('partner.news.posts.autosave.store', $station), ['title' => 'Spam'])
            ->assertForbidden();

        $this->assertNotSame('Hijack', $post->fresh()->title);
        $this->assertSame(1, NewsPost::query()->count());
    }

    public function test_edit_screen_returns_the_publish_date_in_the_input_format(): void
    {
        $station = $this->newsroomStation();
        $post = NewsPost::factory()->scheduled()->create([
            'station_id' => $station->id,
            'published_at' => '2026-12-20 06:15:00',
        ]);

        $this->actingAs($this->actor('editor', $station))
            ->get(route('partner.news.posts.edit', [$station, $post]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('post.published_at', '2026-12-20T06:15')
                ->where('post.status', 'scheduled')
            );
    }
}
