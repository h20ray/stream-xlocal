<?php

namespace Tests\Feature\News;

use Illuminate\Database\Connection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\News\Enums\NewsPostStatus;
use Modules\News\Models\NewsCategory;
use Modules\News\Models\NewsPost;
use Modules\News\Models\NewsTag;
use Modules\Radio\Models\RadioStation;
use Tests\Feature\News\Concerns\CreatesNewsroomStations;
use Tests\TestCase;

class ImportWordPressCommandTest extends TestCase
{
    use CreatesNewsroomStations;
    use RefreshDatabase;

    private const PREFIX = 'wpx_';

    private RadioStation $station;

    protected function setUp(): void
    {
        parent::setUp();

        config(['database.connections.wp_test' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => false,
        ]]);

        $this->station = $this->createStation(['slug' => 'usm-jaya-fm-101-6-semarang']);
        $this->seedWordPress($this->wp());
    }

    public function test_it_imports_posts_taxonomies_and_metadata(): void
    {
        $this->runImport()->assertSuccessful();

        $this->assertSame(4, NewsPost::query()->forStation($this->station)->count());

        $post = $this->importedPost(101);
        $this->assertSame('Hackathon USM & Kota', $post->title);
        $this->assertSame('usm-hackathon', $post->slug);
        $this->assertSame(NewsPostStatus::Published, $post->status);
        $this->assertTrue($post->is_featured);
        $this->assertSame('2026-12-10 18:00:00', $post->published_at?->utc()->format('Y-m-d H:i:s'));
        $this->assertSame('https://media.xlocal.id/usmjaya/uploads/2026/12/a.jpg', $post->featured_image_url);
        $this->assertSame('https://app.example.com/usmjaya/usm-hackathon/', $post->legacy_url);
        $this->assertSame('Redaksi', $post->byline);
        $this->assertNull($post->author_id);
        $this->assertStringNotContainsString('wp:', $post->body);
        $this->assertStringContainsString('<img src="https://media.xlocal.id/usmjaya/uploads/2026/12/a.jpg" alt="Foto">', $post->body);
        $this->assertSame('Paragraf pertama berita.', $post->excerpt);
        $this->assertEqualsCanonicalizing(['apa-kabar-usm', 'sub-news'], $post->categories->pluck('slug')->all());
        $this->assertSame(['jawa-tengah'], $post->tags->pluck('slug')->all());

        $classic = $this->importedPost(102);
        $this->assertFalse($classic->is_featured);
        $this->assertSame("<p>Baris satu</p>\n<p>Baris dua<br>\nlanjut</p>", $classic->body);
        $this->assertSame('https://media.xlocal.id/usmjaya/uploads/2025/01/b.jpg', $classic->featured_image_url);

        $draft = $this->importedPost(103);
        $this->assertSame(NewsPostStatus::Draft, $draft->status);
        $this->assertSame('draf-berita', $draft->slug);
        $this->assertNull($draft->published_at);
        $this->assertNull($draft->legacy_url);
        $this->assertNull($draft->featured_image_url);

        $scheduled = $this->importedPost(104);
        $this->assertSame(NewsPostStatus::Scheduled, $scheduled->status);
        $this->assertSame('2027-01-01 08:00:00', $scheduled->published_at?->utc()->format('Y-m-d H:i:s'));

        $this->assertNull(NewsPost::query()->where('legacy_wp_id', 105)->first(), 'trash is not imported');
        $this->assertNull(NewsPost::query()->where('legacy_wp_id', 106)->first(), 'pages are not imported');

        $parent = NewsCategory::query()->where('slug', 'news')->firstOrFail();
        $this->assertSame($parent->id, NewsCategory::query()->where('slug', 'sub-news')->firstOrFail()->parent_id);
        $this->assertSame(3, NewsCategory::query()->count());
        $this->assertSame(['jawa-tengah'], NewsTag::query()->pluck('slug')->all());
    }

    public function test_rerun_is_idempotent_and_picks_up_changes(): void
    {
        $this->runImport()->assertSuccessful();
        $firstIds = NewsPost::query()->orderBy('id')->pluck('id')->all();

        $this->runImport()
            ->expectsTable(['Item', 'Count'], $this->expectedRows(created: 0, updated: 0, unchanged: 4, categoriesCreated: 0, tagsCreated: 0))
            ->assertSuccessful();

        $this->wp()->table(self::PREFIX.'posts')->where('ID', 101)->update(['post_title' => 'Judul Baru']);

        $this->runImport()
            ->expectsTable(['Item', 'Count'], $this->expectedRows(created: 0, updated: 1, unchanged: 3, categoriesCreated: 0, tagsCreated: 0))
            ->assertSuccessful();

        $this->assertSame($firstIds, NewsPost::query()->orderBy('id')->pluck('id')->all());
        $this->assertSame('Judul Baru', $this->importedPost(101)->title);
    }

    public function test_dry_run_writes_nothing(): void
    {
        $this->runImport(['--dry-run' => true])
            ->expectsTable(['Item', 'Count'], $this->expectedRows(created: 4, updated: 0, unchanged: 0, categoriesCreated: 3, tagsCreated: 1))
            ->assertSuccessful();

        $this->assertSame(0, NewsPost::query()->count());
        $this->assertSame(0, NewsCategory::query()->count());
        $this->assertSame(0, NewsTag::query()->count());
    }

    public function test_min_tag_count_option_controls_tag_import(): void
    {
        $this->runImport(['--min-tag-count' => 1])->assertSuccessful();

        $this->assertEqualsCanonicalizing(['jawa-tengah', 'rare'], NewsTag::query()->pluck('slug')->all());
    }

    public function test_unknown_station_fails(): void
    {
        $this->artisan('news:import-wordpress', ['station' => 'missing', '--connection' => 'wp_test', '--prefix' => self::PREFIX])
            ->assertFailed();
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private function runImport(array $options = []): mixed
    {
        return $this->artisan('news:import-wordpress', array_merge([
            'station' => $this->station->slug,
            '--connection' => 'wp_test',
            '--prefix' => self::PREFIX,
        ], $options));
    }

    /**
     * @return list<array{0: string, 1: int}>
     */
    private function expectedRows(int $created, int $updated, int $unchanged, int $categoriesCreated, int $tagsCreated): array
    {
        return [
            ['Posts created', $created],
            ['Posts updated', $updated],
            ['Posts unchanged', $unchanged],
            ['Posts skipped', 0],
            ['Posts without featured image', 2],
            ['Categories imported', 3],
            ['Categories created', $categoriesCreated],
            ['Tags imported', 1],
            ['Tags created', $tagsCreated],
            ['Tags dropped (below min count)', 1],
            ['Tags dropped (deny-list)', 1],
        ];
    }

    private function importedPost(int $wpId): NewsPost
    {
        return NewsPost::query()->where('station_id', $this->station->id)->where('legacy_wp_id', $wpId)->firstOrFail();
    }

    private function wp(): Connection
    {
        /** @var Connection $connection */
        $connection = DB::connection('wp_test');

        return $connection;
    }

    private function seedWordPress(Connection $wp): void
    {
        $schema = $wp->getSchemaBuilder();
        $p = self::PREFIX;

        $schema->create($p.'posts', function (Blueprint $table) {
            $table->bigIncrements('ID');
            $table->string('post_title')->default('');
            $table->string('post_name')->default('');
            $table->longText('post_content')->default('');
            $table->text('post_excerpt')->default('');
            $table->string('post_status')->default('publish');
            $table->string('post_type')->default('post');
            $table->dateTime('post_date');
            $table->string('guid')->default('');
        });
        $schema->create($p.'postmeta', function (Blueprint $table) {
            $table->bigIncrements('meta_id');
            $table->unsignedBigInteger('post_id');
            $table->string('meta_key');
            $table->longText('meta_value')->nullable();
        });
        $schema->create($p.'terms', function (Blueprint $table) {
            $table->bigIncrements('term_id');
            $table->string('name');
            $table->string('slug');
        });
        $schema->create($p.'term_taxonomy', function (Blueprint $table) {
            $table->bigIncrements('term_taxonomy_id');
            $table->unsignedBigInteger('term_id');
            $table->string('taxonomy');
            $table->unsignedBigInteger('parent')->default(0);
        });
        $schema->create($p.'term_relationships', function (Blueprint $table) {
            $table->unsignedBigInteger('object_id');
            $table->unsignedBigInteger('term_taxonomy_id');
        });
        $schema->create($p.'options', function (Blueprint $table) {
            $table->bigIncrements('option_id');
            $table->string('option_name');
            $table->longText('option_value');
        });

        $wp->table($p.'options')->insert([
            ['option_name' => 'home', 'option_value' => 'https://app.example.com/usmjaya'],
            ['option_name' => 'permalink_structure', 'option_value' => '/%postname%/'],
        ]);

        $gutenberg = "<!-- wp:paragraph -->\n<p>Paragraf pertama berita.</p>\n<!-- /wp:paragraph -->\n\n"
            ."<!-- wp:image {\"id\":201} -->\n<figure class=\"wp-block-image size-large\"><img src=\"https://media.xlocal.id/usmjaya/uploads/2026/12/a.jpg\" alt=\"Foto\" class=\"wp-image-201\"/></figure>\n<!-- /wp:image -->";

        $wp->table($p.'posts')->insert([
            ['ID' => 101, 'post_title' => 'Hackathon USM &amp; Kota', 'post_name' => 'usm-hackathon', 'post_content' => $gutenberg, 'post_status' => 'publish', 'post_type' => 'post', 'post_date' => '2026-12-10 18:00:00', 'guid' => ''],
            ['ID' => 102, 'post_title' => 'Berita Klasik', 'post_name' => 'berita-klasik', 'post_content' => "Baris satu\n\nBaris dua\nlanjut", 'post_status' => 'publish', 'post_type' => 'post', 'post_date' => '2023-05-01 08:00:00', 'guid' => ''],
            ['ID' => 103, 'post_title' => 'Draf Berita', 'post_name' => '', 'post_content' => '<p>Belum selesai</p>', 'post_status' => 'draft', 'post_type' => 'post', 'post_date' => '2026-12-11 09:00:00', 'guid' => ''],
            ['ID' => 104, 'post_title' => 'Terjadwal', 'post_name' => 'terjadwal', 'post_content' => '<p>Nanti</p>', 'post_status' => 'future', 'post_type' => 'post', 'post_date' => '2027-01-01 08:00:00', 'guid' => ''],
            ['ID' => 105, 'post_title' => 'Dibuang', 'post_name' => 'dibuang', 'post_content' => '<p>x</p>', 'post_status' => 'trash', 'post_type' => 'post', 'post_date' => '2026-01-01 08:00:00', 'guid' => ''],
            ['ID' => 106, 'post_title' => 'Home', 'post_name' => 'home', 'post_content' => '<p>x</p>', 'post_status' => 'publish', 'post_type' => 'page', 'post_date' => '2026-01-01 08:00:00', 'guid' => ''],
            ['ID' => 201, 'post_title' => 'a', 'post_name' => 'a', 'post_content' => '', 'post_status' => 'inherit', 'post_type' => 'attachment', 'post_date' => '2026-12-10 18:00:00', 'guid' => 'https://app.example.com/usmjaya/wp-content/uploads/2026/12/a.jpg'],
            ['ID' => 202, 'post_title' => 'b', 'post_name' => 'b', 'post_content' => '', 'post_status' => 'inherit', 'post_type' => 'attachment', 'post_date' => '2025-01-01 08:00:00', 'guid' => 'https://media.xlocal.id/usmjaya/uploads/2025/01/b.jpg'],
        ]);

        $wp->table($p.'postmeta')->insert([
            ['post_id' => 101, 'meta_key' => '_thumbnail_id', 'meta_value' => '201'],
            ['post_id' => 101, 'meta_key' => 'featured', 'meta_value' => '1'],
            ['post_id' => 102, 'meta_key' => '_thumbnail_id', 'meta_value' => '202'],
            ['post_id' => 102, 'meta_key' => 'featured', 'meta_value' => '0'],
            ['post_id' => 201, 'meta_key' => '_wp_attached_file', 'meta_value' => '2026/12/a.jpg'],
        ]);

        $wp->table($p.'terms')->insert([
            ['term_id' => 1, 'name' => 'Apa Kabar USM', 'slug' => 'apa-kabar-usm'],
            ['term_id' => 2, 'name' => 'News', 'slug' => 'news'],
            ['term_id' => 3, 'name' => 'Sub News', 'slug' => 'sub-news'],
            ['term_id' => 10, 'name' => 'jawa tengah', 'slug' => 'jawa-tengah'],
            ['term_id' => 11, 'name' => 'npr', 'slug' => 'npr'],
            ['term_id' => 12, 'name' => 'rare', 'slug' => 'rare'],
        ]);

        $wp->table($p.'term_taxonomy')->insert([
            ['term_taxonomy_id' => 1, 'term_id' => 1, 'taxonomy' => 'category', 'parent' => 0],
            ['term_taxonomy_id' => 2, 'term_id' => 2, 'taxonomy' => 'category', 'parent' => 0],
            ['term_taxonomy_id' => 3, 'term_id' => 3, 'taxonomy' => 'category', 'parent' => 2],
            ['term_taxonomy_id' => 10, 'term_id' => 10, 'taxonomy' => 'post_tag', 'parent' => 0],
            ['term_taxonomy_id' => 11, 'term_id' => 11, 'taxonomy' => 'post_tag', 'parent' => 0],
            ['term_taxonomy_id' => 12, 'term_id' => 12, 'taxonomy' => 'post_tag', 'parent' => 0],
        ]);

        $wp->table($p.'term_relationships')->insert([
            ['object_id' => 101, 'term_taxonomy_id' => 1],
            ['object_id' => 101, 'term_taxonomy_id' => 3],
            ['object_id' => 102, 'term_taxonomy_id' => 2],
            ['object_id' => 101, 'term_taxonomy_id' => 10],
            ['object_id' => 102, 'term_taxonomy_id' => 10],
            ['object_id' => 103, 'term_taxonomy_id' => 10],
            ['object_id' => 101, 'term_taxonomy_id' => 11],
            ['object_id' => 102, 'term_taxonomy_id' => 11],
            ['object_id' => 103, 'term_taxonomy_id' => 11],
            ['object_id' => 101, 'term_taxonomy_id' => 12],
            ['object_id' => 105, 'term_taxonomy_id' => 12],
        ]);
    }
}
