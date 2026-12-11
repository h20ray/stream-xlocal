<?php

namespace Tests\Feature\News;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\News\Enums\NewsPostStatus;
use Modules\News\Enums\NewsroomRole;
use Modules\News\Models\NewsCategory;
use Modules\News\Models\NewsPost;
use Modules\News\Models\NewsTag;
use Modules\Radio\Services\StationService;
use Tests\Feature\News\Concerns\CreatesNewsroomStations;
use Tests\TestCase;

class NewsModelsTest extends TestCase
{
    use CreatesNewsroomStations;
    use RefreshDatabase;

    public function test_tables_and_newsroom_role_column_exist(): void
    {
        foreach (['news_posts', 'news_categories', 'news_tags', 'news_category_post', 'news_post_tag'] as $table) {
            $this->assertTrue(Schema::hasTable($table), $table);
        }

        $this->assertTrue(Schema::hasColumn('radio_station_user', 'newsroom_role'));
    }

    public function test_post_relations_and_casts(): void
    {
        $station = $this->createStation();
        $author = User::factory()->create(['name' => 'Rina']);
        $post = NewsPost::factory()->published()->featured()->create(['station_id' => $station->id, 'author_id' => $author->id]);
        $category = NewsCategory::factory()->create(['station_id' => $station->id]);
        $tag = NewsTag::factory()->create(['station_id' => $station->id]);

        $post->categories()->attach($category);
        $post->tags()->attach($tag);
        $post->refresh();

        $this->assertSame(NewsPostStatus::Published, $post->status);
        $this->assertTrue($post->is_featured);
        $this->assertTrue($post->station->is($station));
        $this->assertSame('Rina', $post->displayAuthor());
        $this->assertTrue($post->categories->first()->is($category));
        $this->assertTrue($post->tags->first()->is($tag));
        $this->assertTrue($category->posts->first()->is($post));
    }

    public function test_display_author_falls_back_to_byline(): void
    {
        $post = NewsPost::factory()->create(['byline' => 'Redaksi']);

        $this->assertSame('Redaksi', $post->displayAuthor());
    }

    public function test_slug_is_unique_per_station_only(): void
    {
        $stationA = $this->createStation();
        $stationB = $this->createStation();
        NewsPost::factory()->create(['station_id' => $stationA->id, 'slug' => 'sama']);
        NewsPost::factory()->create(['station_id' => $stationB->id, 'slug' => 'sama']);

        $this->assertSame('sama-2', NewsPost::uniqueSlugFor($stationA->id, 'Sama'));

        $this->expectException(QueryException::class);
        NewsPost::factory()->create(['station_id' => $stationA->id, 'slug' => 'sama']);
    }

    public function test_body_is_sanitized_on_save(): void
    {
        $post = NewsPost::factory()->create(['body' => '<p onclick="x()">Halo</p><script>alert(1)</script>']);

        $this->assertSame('<p>Halo</p>', $post->fresh()->body);
    }

    public function test_published_at_keeps_the_instant_whatever_the_input_timezone(): void
    {
        $post = NewsPost::factory()->create([
            'published_at' => Carbon::parse('2026-12-10 11:00:00', 'UTC'),
        ]);

        $this->assertSame('2026-12-10 11:00:00', $post->fresh()->published_at->utc()->format('Y-m-d H:i:s'));
        $this->assertSame(
            '2026-12-10 18:00:00',
            DB::table('news_posts')->where('id', $post->id)->value('published_at'),
            'stored as app-timezone (Asia/Jakarta) wall-clock like the rest of the app',
        );
    }

    public function test_publicly_visible_scope(): void
    {
        $station = $this->createStation();
        $visible = NewsPost::factory()->published()->create(['station_id' => $station->id]);
        NewsPost::factory()->scheduled()->create(['station_id' => $station->id]);
        NewsPost::factory()->create(['station_id' => $station->id]);
        NewsPost::factory()->create([
            'station_id' => $station->id,
            'status' => NewsPostStatus::Published,
            'published_at' => now()->addDay(),
        ]);

        $ids = NewsPost::query()->forStation($station)->publiclyVisible()->pluck('id')->all();

        $this->assertSame([$visible->id], $ids);
    }

    public function test_category_parent_and_children(): void
    {
        $station = $this->createStation();
        $parent = NewsCategory::factory()->create(['station_id' => $station->id]);
        $child = NewsCategory::factory()->create(['station_id' => $station->id, 'parent_id' => $parent->id]);

        $this->assertTrue($child->parent->is($parent));
        $this->assertTrue($parent->children->first()->is($child));
    }

    public function test_newsroom_member_helpers_keep_manager_relation_intact(): void
    {
        $station = $this->createStation();
        $manager = User::factory()->create();
        $reporter = User::factory()->create();

        $station->managers()->attach($manager->id, ['role' => 'manager']);
        $station->newsroomMembers()->attach($reporter->id, ['newsroom_role' => NewsroomRole::Contributor->value]);
        $station->managers()->updateExistingPivot($manager->id, ['newsroom_role' => NewsroomRole::Editor->value]);

        $this->assertSame(NewsroomRole::Editor, $station->newsroomRoleFor($manager));
        $this->assertSame(NewsroomRole::Contributor, $station->newsroomRoleFor($reporter));
        $this->assertSame([$manager->id], $station->managers()->pluck('users.id')->all());
        $this->assertEqualsCanonicalizing([$manager->id, $reporter->id], $station->newsroomMembers()->pluck('users.id')->all());
        $this->assertSame([$station->id], $reporter->newsroomStations()->pluck('radio_stations.id')->all());

        $station->newsroomMembers()->updateExistingPivot($reporter->id, ['newsroom_role' => null]);
        $this->assertNull($station->newsroomRoleFor($reporter));
        $this->assertSame([], $reporter->newsroomStations()->pluck('radio_stations.id')->all());
    }

    public function test_admin_station_update_keeps_newsroom_settings(): void
    {
        $station = $this->createStation(newsPath: 'kabar');

        app(StationService::class)->update($station, [
            'name' => 'Renamed',
            'settings_json' => ['lyrics_enabled' => true],
        ]);

        $settings = $station->fresh()->settings_json;
        $this->assertTrue($settings['lyrics_enabled']);
        $this->assertSame(['enabled' => true, 'path' => 'kabar'], $settings['newsroom']);
    }

    public function test_enum_labels_are_translated(): void
    {
        app()->setLocale('id');

        $this->assertSame('Menunggu Tinjauan', NewsPostStatus::Pending->label());
        $this->assertSame('Kontributor', NewsroomRole::Contributor->label());
    }
}
