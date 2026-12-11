<?php

namespace Tests\Feature\News;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Modules\News\Services\NewsroomSettings;
use Modules\News\Services\NewsroomStationResolver;
use Modules\Radio\Models\RadioStation;
use Tests\Feature\News\Concerns\CreatesNewsroomStations;
use Tests\TestCase;

class NewsroomStationResolverTest extends TestCase
{
    use CreatesNewsroomStations;
    use RefreshDatabase;

    private NewsroomStationResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->resolver = app(NewsroomStationResolver::class);

        // Same group attributes as modules/News/Routes/web.php, with probe
        // routes, to exercise the {newsroomStation} binding over HTTP.
        Route::middleware('web')
            ->prefix('{newsroomStation}/{newsPath}')
            ->where([
                'newsroomStation' => NewsroomStationResolver::ALIAS_PATTERN,
                'newsPath' => NewsroomSettings::PATH_PATTERN,
            ])
            ->name('news-probe.')
            ->group(function (): void {
                Route::get('/', fn (RadioStation $newsroomStation): string => 'index:'.$newsroomStation->id)->name('index');
                Route::get('{slug}', fn (RadioStation $newsroomStation, string $newsPath, string $slug): string => 'show:'.$newsroomStation->id.':'.$slug)->name('show');
            });
    }

    public function test_it_resolves_by_route_alias(): void
    {
        $station = $this->createStation(['custom_slug' => 'usmjaya']);
        $station->routeAlias()->create(['alias' => 'usmjaya', 'model_type' => $station->getMorphClass(), 'model_id' => $station->id]);

        $this->assertTrue($station->is($this->resolver->find('usmjaya', 'berita')));
        $this->get('/usmjaya/berita')->assertOk()->assertSee('index:'.$station->id);
        $this->get('/usmjaya/berita/some-post')->assertOk()->assertSee('show:'.$station->id.':some-post');
    }

    public function test_it_resolves_by_custom_slug_and_by_slug(): void
    {
        $byCustomSlug = $this->createStation(['custom_slug' => 'jaya']);
        $bySlug = $this->createStation(['slug' => 'usm-jaya-fm-101-6-semarang']);

        $this->assertTrue($byCustomSlug->is($this->resolver->find('jaya', 'berita')));
        $this->assertTrue($bySlug->is($this->resolver->find('usm-jaya-fm-101-6-semarang', 'berita')));
    }

    public function test_it_uses_the_station_newsroom_path(): void
    {
        $station = $this->createStation(['slug' => 'kabar-fm'], newsPath: 'kabar');

        $this->assertNotNull($this->resolver->find('kabar-fm', 'kabar'));
        $this->assertNull($this->resolver->find('kabar-fm', 'berita'));
        $this->get('/kabar-fm/kabar')->assertOk();
        $this->get('/kabar-fm/berita')->assertNotFound();
        $this->assertSame(
            ['newsroomStation' => 'kabar-fm', 'newsPath' => 'kabar'],
            $this->resolver->routeParameters($station),
        );
    }

    public function test_non_premium_station_is_not_resolved(): void
    {
        $this->createStation(['slug' => 'free-fm'], premium: false);

        $this->assertNull($this->resolver->find('free-fm', 'berita'));
        $this->get('/free-fm/berita')->assertNotFound();
    }

    public function test_disabled_newsroom_is_not_resolved(): void
    {
        $this->createStation(['slug' => 'quiet-fm'], newsroomEnabled: false);

        $this->assertNull($this->resolver->find('quiet-fm', 'berita'));
        $this->get('/quiet-fm/berita/post')->assertNotFound();
    }

    public function test_unpublished_or_private_station_is_not_resolved(): void
    {
        $this->createStation(['slug' => 'draft-fm', 'status' => 'draft']);
        $this->createStation(['slug' => 'hidden-fm', 'visibility' => 'private']);

        $this->assertNull($this->resolver->find('draft-fm', 'berita'));
        $this->assertNull($this->resolver->find('hidden-fm', 'berita'));
    }

    public function test_unknown_alias_returns_not_found(): void
    {
        $this->assertNull($this->resolver->find('nope', 'berita'));
        $this->get('/nope/berita')->assertNotFound();
    }

    public function test_settings_default_and_validation(): void
    {
        $station = $this->createStation(newsroomEnabled: false);
        $settings = NewsroomSettings::forStation($station);

        $this->assertFalse($settings->enabled);
        $this->assertSame('berita', $settings->path);

        NewsroomSettings::save($station, true, 'News');
        $this->assertSame('news', NewsroomSettings::forStation($station->fresh())->path);

        $this->expectException(ValidationException::class);
        NewsroomSettings::save($station, true, 'bad path/');
    }
}
