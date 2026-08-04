<?php

namespace Tests\Feature\Radio;

use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Modules\Radio\Models\RadioSanitizationRule;
use Modules\Radio\Services\Analytics\TrackSanitizer;
use Tests\TestCase;

class SanitizationRuleTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->admin = User::factory()->create([
            'role' => UserRole::Admin,
        ]);
    }

    public function test_admin_can_view_sanitization_rules_manager(): void
    {
        RadioSanitizationRule::create([
            'rule_type' => 'artist_variant',
            'pattern_from' => 'tulu',
            'replacement_to' => 'Tulus',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->get('/admin/radio/plugins/sanitization');

        $response->assertOk();
    }

    public function test_admin_can_create_and_update_sanitization_rule(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/radio/plugins/sanitization', [
            'rule_type' => 'artist_variant',
            'pattern_from' => 'tulu',
            'replacement_to' => 'Tulus',
            'is_active' => true,
            'notes' => 'Typo fix',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('radio_sanitization_rules', [
            'rule_type' => 'artist_variant',
            'pattern_from' => 'tulu',
            'replacement_to' => 'Tulus',
        ]);

        /** @var TrackSanitizer $sanitizer */
        $sanitizer = app(TrackSanitizer::class);
        $result = $sanitizer->sanitize('Gajah', 'tulu');

        $this->assertSame('Tulus', $result['artist']);
    }

    public function test_admin_can_export_and_import_sanitization_json(): void
    {
        RadioSanitizationRule::create([
            'rule_type' => 'artist_variant',
            'pattern_from' => 'sheila on7',
            'replacement_to' => 'Sheila On 7',
            'is_active' => true,
        ]);

        $exportResponse = $this->actingAs($this->admin)->get('/admin/radio/plugins/sanitization/export');
        $exportResponse->assertOk();
        $exportResponse->assertHeader('content-disposition', 'attachment; filename=sanitization.json');

        // Test Import JSON
        $jsonPayload = json_encode([
            'artist_variants' => [
                'dmassiv' => "d'massiv",
            ],
            'preserve_acronyms' => [
                'XCX',
            ],
        ]);

        $file = UploadedFile::fake()->createWithContent('sanitization.json', $jsonPayload);

        $importResponse = $this->actingAs($this->admin)->post('/admin/radio/plugins/sanitization/import', [
            'file' => $file,
        ]);

        $importResponse->assertRedirect();
        $this->assertDatabaseHas('radio_sanitization_rules', [
            'rule_type' => 'artist_variant',
            'pattern_from' => 'dmassiv',
            'replacement_to' => "d'massiv",
        ]);
    }

    public function test_admin_can_run_sandbox_test(): void
    {
        RadioSanitizationRule::create([
            'rule_type' => 'artist_variant',
            'pattern_from' => 'tulu',
            'replacement_to' => 'Tulus',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->postJson('/admin/radio/plugins/sanitization/test', [
            'raw_title' => 'Tulu - Gajah (Official Video)',
            'raw_artist' => 'Tulu',
        ]);

        $response->assertOk()
            ->assertJson([
                'output' => [
                    'title' => 'Gajah',
                    'artist' => 'Tulus',
                ],
            ]);
    }
}
