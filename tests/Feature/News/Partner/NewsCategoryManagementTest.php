<?php

namespace Tests\Feature\News\Partner;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\News\Models\NewsCategory;
use Modules\News\Models\NewsPost;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\News\Partner\Concerns\ActsInNewsroom;
use Tests\TestCase;

class NewsCategoryManagementTest extends TestCase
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
            'editor' => ['editor', true],
            'author' => ['author', false],
            'contributor' => ['contributor', false],
            'global admin' => ['admin', true],
        ];
    }

    #[DataProvider('roleAccess')]
    public function test_only_owner_editor_and_admin_manage_categories(string $role, bool $allowed): void
    {
        $station = $this->newsroomStation();
        $this->actingAs($this->actor($role, $station));

        $this->get(route('partner.news.categories.index', $station))->assertStatus($allowed ? 200 : 403);
        $this->post(route('partner.news.categories.store', $station), ['name' => 'Politik'])
            ->assertStatus($allowed ? 302 : 403);

        $this->assertSame($allowed ? 1 : 0, NewsCategory::query()->count());
    }

    public function test_add_rename_reparent_and_slug_uniqueness(): void
    {
        $station = $this->newsroomStation();
        $this->actingAs($this->actor('editor', $station));

        $this->post(route('partner.news.categories.store', $station), ['name' => 'Daerah']);
        $this->post(route('partner.news.categories.store', $station), ['name' => 'Daerah']);
        $this->assertEqualsCanonicalizing(['daerah', 'daerah-2'], NewsCategory::query()->pluck('slug')->all());

        $parent = NewsCategory::query()->where('slug', 'daerah')->sole();
        $child = NewsCategory::query()->where('slug', 'daerah-2')->sole();

        $this->put(route('partner.news.categories.update', [$station, $child]), ['name' => 'Semarang', 'parent_id' => $parent->id])
            ->assertSessionHasNoErrors();
        $child->refresh();
        $this->assertSame('Semarang', $child->name);
        $this->assertSame($parent->id, $child->parent_id);

        // A category cannot become a child of its own descendant.
        $this->put(route('partner.news.categories.update', [$station, $parent]), ['name' => 'Daerah', 'parent_id' => $child->id])
            ->assertSessionHasErrors('parent_id');

        $this->get(route('partner.news.categories.index', $station))
            ->assertInertia(fn (Assert $page) => $page
                ->component('partner/news/Categories')
                ->where('categories.0.id', $parent->id)
                ->where('categories.1.depth', 1)
            );
    }

    public function test_delete_keeps_posts_and_moves_children_up(): void
    {
        $station = $this->newsroomStation();
        $root = NewsCategory::factory()->create(['station_id' => $station->id]);
        $doomed = NewsCategory::factory()->create(['station_id' => $station->id, 'parent_id' => $root->id]);
        $child = NewsCategory::factory()->create(['station_id' => $station->id, 'parent_id' => $doomed->id]);
        $post = NewsPost::factory()->create(['station_id' => $station->id]);
        $post->categories()->attach([$doomed->id, $root->id]);

        $this->actingAs($this->actor('owner', $station))
            ->delete(route('partner.news.categories.destroy', [$station, $doomed]))
            ->assertRedirect();

        $this->assertNull($doomed->fresh());
        $this->assertNotNull($post->fresh());
        $this->assertSame([$root->id], $post->categories()->pluck('news_categories.id')->all());
        $this->assertSame($root->id, $child->fresh()->parent_id);
    }

    public function test_categories_of_other_stations_cannot_be_touched_or_used_as_parent(): void
    {
        $station = $this->newsroomStation();
        $foreign = NewsCategory::factory()->create();
        $this->actingAs($this->actor('owner', $station));

        $this->put(route('partner.news.categories.update', [$station, $foreign]), ['name' => 'X'])->assertNotFound();
        $this->delete(route('partner.news.categories.destroy', [$station, $foreign]))->assertNotFound();
        $this->post(route('partner.news.categories.store', $station), ['name' => 'Y', 'parent_id' => $foreign->id])
            ->assertSessionHasErrors('parent_id');
    }
}
