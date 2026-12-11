<?php

namespace Tests\Feature\News\Partner;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\News\Enums\NewsPostStatus;
use Modules\News\Models\NewsPost;
use Tests\Feature\News\Partner\Concerns\ActsInNewsroom;
use Tests\TestCase;

class NewsPostTrashTest extends TestCase
{
    use ActsInNewsroom;
    use RefreshDatabase;

    public function test_trash_restore_and_delete_permanently_as_editor(): void
    {
        $station = $this->newsroomStation();
        $post = NewsPost::factory()->published()->create(['station_id' => $station->id]);
        $this->actingAs($this->actor('editor', $station));

        $this->delete(route('partner.news.posts.trash', [$station, $post]))
            ->assertRedirect(route('partner.news.posts.index', $station));
        $this->assertSame(NewsPostStatus::Trash, $post->fresh()->status);

        $this->post(route('partner.news.posts.restore', [$station, $post]))->assertRedirect();
        $this->assertSame(NewsPostStatus::Draft, $post->fresh()->status);

        $this->delete(route('partner.news.posts.trash', [$station, $post]));
        $this->delete(route('partner.news.posts.destroy', [$station, $post]))->assertRedirect();
        $this->assertNull($post->fresh());
    }

    public function test_delete_permanently_only_works_on_trashed_posts(): void
    {
        $station = $this->newsroomStation();
        $post = NewsPost::factory()->published()->create(['station_id' => $station->id]);

        $this->actingAs($this->actor('owner', $station))
            ->delete(route('partner.news.posts.destroy', [$station, $post]))
            ->assertForbidden();

        $this->assertNotNull($post->fresh());
    }

    public function test_contributor_may_trash_own_draft_but_not_restore_or_purge(): void
    {
        $station = $this->newsroomStation();
        $contributor = $this->actor('contributor', $station);
        $draft = NewsPost::factory()->create(['station_id' => $station->id, 'author_id' => $contributor->id]);
        $published = NewsPost::factory()->published()->create(['station_id' => $station->id, 'author_id' => $contributor->id]);
        $this->actingAs($contributor);

        $this->delete(route('partner.news.posts.trash', [$station, $draft]))->assertRedirect();
        $this->assertSame(NewsPostStatus::Trash, $draft->fresh()->status);

        $this->post(route('partner.news.posts.restore', [$station, $draft]))->assertForbidden();
        $this->delete(route('partner.news.posts.destroy', [$station, $draft]))->assertForbidden();
        $this->delete(route('partner.news.posts.trash', [$station, $published]))->assertForbidden();
    }

    public function test_author_restores_own_post_but_cannot_purge_it(): void
    {
        $station = $this->newsroomStation();
        $author = $this->actor('author', $station);
        $post = NewsPost::factory()->trashed()->create(['station_id' => $station->id, 'author_id' => $author->id]);
        $foreign = NewsPost::factory()->published()->create(['station_id' => $station->id]);
        $this->actingAs($author);

        $this->delete(route('partner.news.posts.destroy', [$station, $post]))->assertForbidden();
        $this->post(route('partner.news.posts.restore', [$station, $post]))->assertRedirect();
        $this->assertSame(NewsPostStatus::Draft, $post->fresh()->status);
        $this->delete(route('partner.news.posts.trash', [$station, $foreign]))->assertForbidden();
    }

    public function test_global_admin_can_purge(): void
    {
        $station = $this->newsroomStation();
        $post = NewsPost::factory()->trashed()->create(['station_id' => $station->id]);

        $this->actingAs($this->actor('admin', $station))
            ->delete(route('partner.news.posts.destroy', [$station, $post]))
            ->assertRedirect();

        $this->assertNull($post->fresh());
    }
}
