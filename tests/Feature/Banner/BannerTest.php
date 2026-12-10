<?php

namespace Tests\Feature\Banner;

use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Banner\Models\Banner;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BannerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    // ── Helpers ──────────────────────────────────────────────────────────────────

    private function adminUser(): User
    {
        return User::factory()->create(['role' => UserRole::Admin]);
    }

    private function editorUser(): User
    {
        return User::factory()->create(['role' => UserRole::Editor]);
    }

    private function regularUser(): User
    {
        return User::factory()->create(['role' => UserRole::User]);
    }

    private function makeBanner(array $attrs = []): Banner
    {
        return Banner::create(array_merge([
            'title' => 'Test Banner',
            'image_url' => 'https://example.com/banner.jpg',
            'placement' => ['home'],
            'is_active' => true,
            'sort_order' => 0,
        ], $attrs));
    }

    // ── Active Scope ──────────────────────────────────────────────────────────────

    #[Test]
    public function active_scope_excludes_inactive_banners(): void
    {
        $this->makeBanner(['is_active' => false]);
        $this->assertCount(0, Banner::active()->get());
    }

    #[Test]
    public function active_scope_excludes_expired_banners(): void
    {
        $this->makeBanner(['ends_at' => now()->subDay()]);
        $this->assertCount(0, Banner::active()->get());
    }

    #[Test]
    public function active_scope_excludes_future_banners(): void
    {
        $this->makeBanner(['starts_at' => now()->addDay()]);
        $this->assertCount(0, Banner::active()->get());
    }

    #[Test]
    public function active_scope_includes_live_banners(): void
    {
        $this->makeBanner();
        $this->assertCount(1, Banner::active()->get());
    }

    // ── Placement Scope ────────────────────────────────────────────────────────

    #[Test]
    public function for_page_scope_filters_by_placement(): void
    {
        $this->makeBanner(['placement' => ['home']]);
        $this->makeBanner(['placement' => ['discover']]);

        $this->assertCount(1, Banner::active()->forPage('home')->get());
        $this->assertCount(1, Banner::active()->forPage('discover')->get());
    }

    // ── Admin CRUD ─────────────────────────────────────────────────────────────

    #[Test]
    public function admin_can_view_banner_list(): void
    {
        $this->actingAs($this->adminUser())
            ->get('/admin/banner/banners')
            ->assertOk();
    }

    #[Test]
    public function regular_user_cannot_view_banner_list(): void
    {
        $this->actingAs($this->regularUser())
            ->get('/admin/banner/banners')
            ->assertForbidden();
    }

    #[Test]
    public function admin_can_create_banner(): void
    {
        Storage::fake('public');

        $this->actingAs($this->adminUser())
            ->post('/admin/banner/banners', [
                'title' => 'New Banner',
                'image' => UploadedFile::fake()->image('banner.jpg', 928, 252),
                'link_url' => 'https://example.com',
                'link_target' => '_blank',
                'placement' => ['home', 'discover'],
                'is_active' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('banners', [
            'title' => 'New Banner',
            'link_url' => 'https://example.com',
        ]);
    }

    #[Test]
    public function admin_can_update_banner(): void
    {
        $banner = $this->makeBanner();

        $this->actingAs($this->adminUser())
            ->put("/admin/banner/banners/{$banner->id}", [
                'title' => 'Updated Banner',
                'image_url' => $banner->image_url,
                'placement' => ['home'],
                'is_active' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('banners', ['title' => 'Updated Banner']);
    }

    #[Test]
    public function admin_can_delete_banner(): void
    {
        $banner = $this->makeBanner();

        $this->actingAs($this->adminUser())
            ->delete("/admin/banner/banners/{$banner->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('banners', ['id' => $banner->id]);
    }

    #[Test]
    public function admin_can_toggle_banner_status(): void
    {
        $banner = $this->makeBanner(['is_active' => true]);

        $this->actingAs($this->adminUser())
            ->post("/admin/banner/banners/{$banner->id}/toggle")
            ->assertRedirect();

        $this->assertFalse($banner->fresh()->is_active);
    }

    #[Test]
    public function enforces_max_banner_limit(): void
    {
        for ($i = 0; $i < config('banner.max_banners', 10); $i++) {
            $this->makeBanner(['title' => "Banner {$i}"]);
        }

        $this->actingAs($this->adminUser())
            ->post('/admin/banner/banners', [
                'title' => 'One Too Many',
                'image_url' => 'https://example.com/extra.jpg',
                'placement' => ['home'],
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('limit');
    }

    // ── Public API ────────────────────────────────────────────────────────────

    #[Test]
    public function public_api_returns_active_banners_for_page(): void
    {
        $this->makeBanner(['placement' => ['home']]);
        $this->makeBanner(['placement' => ['discover']]);

        $response = $this->getJson('/api/v1/banners?page=home');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.placement.0', 'home');
    }

    #[Test]
    public function public_api_does_not_return_expired_banners(): void
    {
        $this->makeBanner(['ends_at' => now()->subDay()]);

        $this->getJson('/api/v1/banners?page=home')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    #[Test]
    public function click_tracking_increments_count(): void
    {
        $banner = $this->makeBanner();

        $this->postJson("/api/v1/banners/{$banner->id}/click", [
            'page' => 'home',
        ])->assertOk()->assertJsonPath('status', 'ok');

        $this->assertEquals(1, $banner->fresh()->click_count);
        $this->assertDatabaseHas('banner_click_logs', [
            'banner_id' => $banner->id,
            'page' => 'home',
        ]);
    }

    #[Test]
    public function click_tracking_requires_active_banner(): void
    {
        $banner = $this->makeBanner(['is_active' => false]);

        $this->postJson("/api/v1/banners/{$banner->id}/click", ['page' => 'home'])
            ->assertNotFound();
    }

    // ── Settings ──────────────────────────────────────────────────────────────

    #[Test]
    public function admin_can_view_and_update_settings(): void
    {
        $this->actingAs($this->adminUser())
            ->get('/admin/banner/settings')
            ->assertOk();

        $this->actingAs($this->adminUser())
            ->post('/admin/banner/settings', [
                'banner_autoplay_interval_ms' => 4000,
                'banner_transition' => 'slide',
                'banner_enabled' => true,
                'banner_show_indicators' => false,
                'banner_show_arrows' => true,
            ])
            ->assertRedirect();
    }

    // ── Analytics ─────────────────────────────────────────────────────────────

    #[Test]
    public function admin_can_view_analytics(): void
    {
        $this->actingAs($this->adminUser())
            ->get('/admin/banner/analytics')
            ->assertOk();
    }

    #[Test]
    public function public_api_returns_empty_when_banners_disabled(): void
    {
        $this->makeBanner(['placement' => ['home']]);

        // Warm cache while enabled
        $this->getJson('/api/v1/banners?page=home')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        // Disable via admin settings (also invalidates cache)
        $this->actingAs($this->adminUser())
            ->post('/admin/banner/settings', [
                'banner_autoplay_interval_ms' => 5000,
                'banner_transition' => 'fade',
                'banner_enabled' => 'false',
                'banner_show_indicators' => 'true',
                'banner_show_arrows' => 'true',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->getJson('/api/v1/banners?page=home')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    #[Test]
    public function update_preserves_relative_image_path_and_deletes_replaced_local_file(): void
    {
        Storage::fake('public');

        $this->actingAs($this->adminUser())
            ->post('/admin/banner/banners', [
                'title' => 'Local Banner',
                'image' => UploadedFile::fake()->image('first.jpg', 928, 252),
                'placement' => ['home'],
                'is_active' => 'true',
            ])
            ->assertSessionHasNoErrors();

        $banner = Banner::firstOrFail();
        $originalRawPath = $banner->getRawOriginal('image_url');
        $this->assertStringStartsWith('banners/', $originalRawPath);
        Storage::disk('public')->assertExists($originalRawPath);

        // Update metadata only (sending accessor URL back) must keep raw relative path
        $this->actingAs($this->adminUser())
            ->put("/admin/banner/banners/{$banner->id}", [
                'title' => 'Local Banner Edited',
                'image_url' => $banner->image_url,
                'placement' => ['home'],
                'is_active' => 'false',
            ])
            ->assertSessionHasNoErrors();

        $banner->refresh();
        $this->assertSame($originalRawPath, $banner->getRawOriginal('image_url'));
        $this->assertFalse($banner->is_active);

        // Replacing image deletes old local file
        $this->actingAs($this->adminUser())
            ->put("/admin/banner/banners/{$banner->id}", [
                'title' => 'Local Banner Replaced',
                'image' => UploadedFile::fake()->image('second.jpg', 928, 252),
                'placement' => ['home'],
                'is_active' => 'true',
            ])
            ->assertSessionHasNoErrors();

        Storage::disk('public')->assertMissing($originalRawPath);
        Storage::disk('public')->assertExists($banner->fresh()->getRawOriginal('image_url'));
    }

    #[Test]
    public function rejects_non_http_link_url_and_truncates_long_click_headers(): void
    {
        $this->actingAs($this->adminUser())
            ->post('/admin/banner/banners', [
                'title' => 'Bad Link Banner',
                'image_url' => 'https://example.com/banner.jpg',
                'link_url' => 'javascript:alert(1)',
                'placement' => ['home'],
            ])
            ->assertSessionHasErrors('link_url');

        $banner = $this->makeBanner();
        $longHeader = str_repeat('a', 400);

        $this->withHeaders([
            'User-Agent' => $longHeader,
            'Referer' => 'https://example.com/'.$longHeader,
        ])->postJson("/api/v1/banners/{$banner->id}/click", ['page' => 'home'])
            ->assertOk();

        $log = $banner->clickLogs()->firstOrFail();
        $this->assertLessThanOrEqual(255, strlen((string) $log->user_agent));
        $this->assertLessThanOrEqual(255, strlen((string) $log->referer));
    }
}
