<?php

namespace Tests\Feature\Radio;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Radio\Models\RadioNetwork;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Services\StationSearchService;
use Tests\TestCase;

class StationSearchTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createStation(array $overrides = []): RadioStation
    {
        static $counter = 1;
        $idx = $counter++;

        return RadioStation::create(array_merge([
            'provider' => 'manual',
            'name' => "Test Station {$idx}",
            'slug' => "test-station-{$idx}",
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => "https://stream.example.com/radio-{$idx}.mp3",
        ], $overrides));
    }

    public function test_compact_name_matches_usmjaya_across_all_six_endpoints(): void
    {
        $usm = $this->createStation([
            'name' => 'USM Jaya',
            'slug' => 'usm-jaya',
            'frequency' => '101.4 FM',
            'city' => 'Semarang',
        ]);

        $other = $this->createStation([
            'name' => 'Delta FM',
            'slug' => 'delta-fm',
            'frequency' => '99.1 FM',
            'city' => 'Jakarta',
        ]);

        // 1. Front live search
        $this->getJson(route('radio.search', ['q' => 'usmjaya']))
            ->assertOk()
            ->assertJsonCount(1, 'stations')
            ->assertJsonFragment(['id' => $usm->id, 'name' => 'USM Jaya'])
            ->assertJsonMissing(['id' => $other->id]);

        // 2. Front discover
        $this->get(route('discover', ['q' => 'usmjaya']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('front/Discover')
                ->has('stations.data', 1)
                ->where('stations.data.0.id', $usm->id)
            );

        // 3. Public API index
        $this->getJson(route('api.radio.stations.index', ['search' => 'usmjaya']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment(['id' => $usm->id]);

        // 4. Admin station management
        $this->actingAs($this->admin)
            ->get(route('admin.radio.stations.index', ['search' => 'usmjaya']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('radio/Stations')
                ->has('stations.data', 1)
                ->where('stations.data.0.id', $usm->id)
            );

        // 5. Admin monitoring
        $this->actingAs($this->admin)
            ->get(route('admin.radio.monitoring', ['search' => 'usmjaya']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('radio/Monitoring')
                ->has('stations.data', 1)
                ->where('stations.data.0.id', $usm->id)
            );

        // 6. Admin harvester station search
        $this->actingAs($this->admin)
            ->getJson(route('admin.radio.plugins.auto-harvester.stations', ['search' => 'usmjaya']))
            ->assertOk()
            ->assertJsonCount(1, 'stations')
            ->assertJsonFragment(['id' => $usm->id, 'name' => 'USM Jaya']);
    }

    public function test_frequency_compact_match_1014_finds_101_4_fm(): void
    {
        $station = $this->createStation([
            'name' => 'USM Jaya',
            'slug' => 'usm-jaya',
            'frequency' => '101.4 FM',
        ]);

        $this->createStation([
            'name' => 'Other FM',
            'slug' => 'other-fm',
            'frequency' => '98.7 FM',
        ]);

        $this->getJson(route('radio.search', ['q' => '1014']))
            ->assertOk()
            ->assertJsonCount(1, 'stations')
            ->assertJsonFragment(['id' => $station->id]);
    }

    public function test_multi_word_and_city_alias_matching(): void
    {
        $pramborsJakarta = $this->createStation([
            'name' => 'Prambors FM',
            'slug' => 'prambors-jakarta',
            'city' => 'Jakarta',
        ]);

        $pramborsBandung = $this->createStation([
            'name' => 'Prambors Bandung',
            'slug' => 'prambors-bandung',
            'city' => 'Bandung',
        ]);

        $jogjaStation = $this->createStation([
            'name' => 'Geronimo FM',
            'slug' => 'geronimo-fm',
            'city' => 'Yogyakarta',
        ]);

        // Multi-word: "jakarta prambors" matches Prambors in Jakarta, not Bandung
        $this->getJson(route('radio.search', ['q' => 'jakarta prambors']))
            ->assertOk()
            ->assertJsonCount(1, 'stations')
            ->assertJsonFragment(['id' => $pramborsJakarta->id])
            ->assertJsonMissing(['id' => $pramborsBandung->id]);

        // City alias: "jogja" matches Yogyakarta
        $this->getJson(route('radio.search', ['q' => 'jogja']))
            ->assertOk()
            ->assertJsonCount(1, 'stations')
            ->assertJsonFragment(['id' => $jogjaStation->id]);
    }

    public function test_subsequence_and_levenshtein_typo_tolerance(): void
    {
        $prambors = $this->createStation([
            'name' => 'Prambors',
            'slug' => 'prambors',
            'city' => 'Jakarta',
        ]);

        $usm = $this->createStation([
            'name' => 'USM Jaya',
            'slug' => 'usm-jaya',
            'city' => 'Semarang',
        ]);

        // Subsequence: pmbrs -> Prambors
        $this->getJson(route('radio.search', ['q' => 'pmbrs']))
            ->assertOk()
            ->assertJsonFragment(['id' => $prambors->id]);

        // Typo: prambros -> Prambors
        $this->getJson(route('radio.search', ['q' => 'prambros']))
            ->assertOk()
            ->assertJsonFragment(['id' => $prambors->id]);

        // Multi-word typo: usm jyaa -> USM Jaya
        $this->getJson(route('radio.search', ['q' => 'usm jyaa']))
            ->assertOk()
            ->assertJsonFragment(['id' => $usm->id]);
    }

    public function test_relevance_ordering_ranks_name_above_description(): void
    {
        $descOnly = $this->createStation([
            'name' => 'Evening Lounge',
            'slug' => 'evening-lounge',
            'description' => 'Playing jazz classics all night long.',
        ]);

        $exactName = $this->createStation([
            'name' => 'Jazz',
            'slug' => 'jazz-fm',
            'description' => 'Contemporary hits.',
        ]);

        $prefixName = $this->createStation([
            'name' => 'Jazz Nusantara',
            'slug' => 'jazz-nusantara',
            'description' => 'Smooth tunes.',
        ]);

        $response = $this->getJson(route('radio.search', ['q' => 'jazz']));
        $response->assertOk();

        $ids = collect($response->json('stations'))->pluck('id')->all();
        $this->assertSame([$exactName->id, $prefixName->id, $descOnly->id], $ids);
    }

    public function test_visibility_isolation_prevents_private_or_draft_leak_via_fuzzy_fallback(): void
    {
        $publicStation = $this->createStation([
            'name' => 'Prambors',
            'slug' => 'prambors-public',
            'status' => 'published',
            'visibility' => 'public',
        ]);

        $privateStation = $this->createStation([
            'name' => 'Prambors Private',
            'slug' => 'prambors-private',
            'status' => 'published',
            'visibility' => 'private',
        ]);

        $draftStation = $this->createStation([
            'name' => 'Prambors Draft',
            'slug' => 'prambors-draft',
            'status' => 'draft',
            'visibility' => 'public',
        ]);

        // Trigger Stage 2 fuzzy fallback with typo "prambros"
        $response = $this->getJson(route('radio.search', ['q' => 'prambros']));
        $response->assertOk();

        $ids = collect($response->json('stations'))->pluck('id')->all();
        $this->assertContains($publicStation->id, $ids);
        $this->assertNotContains($privateStation->id, $ids);
        $this->assertNotContains($draftStation->id, $ids);
    }

    public function test_literal_percent_wildcard_does_not_match_all_rows(): void
    {
        $this->createStation([
            'name' => 'Normal Radio',
            'slug' => 'normal-radio',
        ]);

        $this->createStation([
            'name' => 'Another Radio',
            'slug' => 'another-radio',
        ]);

        $this->getJson(route('radio.search', ['q' => '%']))
            ->assertOk()
            ->assertJsonCount(0, 'stations');
    }

    public function test_auto_sync_and_cache_invalidation_on_create_update_and_reindex_command(): void
    {
        $network = RadioNetwork::create([
            'name' => 'MRA Media',
            'slug' => 'mra-media',
        ]);

        $station = $this->createStation([
            'name' => 'Hard Rock FM',
            'slug' => 'hard-rock-fm',
            'city' => 'Jakarta',
            'tags' => ['classic-rock', 'morning-show'],
            'network_id' => $network->id,
            'description' => 'Excluded description keyword xyzunique',
        ]);

        $this->assertNotNull($station->search_text);
        $this->assertStringContainsString('hardrockfm', $station->search_text);
        $this->assertStringContainsString('mra media', $station->search_text);
        $this->assertStringContainsString('jkt dki jabodetabek', $station->search_text);
        $this->assertStringNotContainsString('xyzunique', $station->search_text);

        // Warm the fuzzy cache
        $this->getJson(route('radio.search', ['q' => 'hrdrc']))->assertOk();
        $this->assertTrue(Cache::has(StationSearchService::CACHE_KEY));

        // Updating an indexed attribute updates search_text and flushes cache
        $station->update(['name' => 'Cosmopolitan FM']);
        $station->refresh();

        $this->assertStringContainsString('cosmopolitanfm', (string) $station->search_text);
        $this->assertFalse(Cache::has(StationSearchService::CACHE_KEY));

        // Reindex command rebuilds search_text and flushes cache
        Cache::put(StationSearchService::CACHE_KEY, ['stale'], 300);
        $this->artisan('radio:reindex-search')->assertExitCode(0);
        $this->assertFalse(Cache::has(StationSearchService::CACHE_KEY));
    }

    public function test_non_indexed_updates_keep_the_fuzzy_cache_warm(): void
    {
        $station = $this->createStation(['name' => 'Hard Rock FM', 'slug' => 'hard-rock-fm']);

        Cache::put(StationSearchService::CACHE_KEY, ['warm'], 300);

        // Health checks touch every station each minute and must not evict the index.
        $station->update(['health_status' => 'online', 'last_health_check' => now()]);
        $this->assertTrue(Cache::has(StationSearchService::CACHE_KEY));

        $station->update(['slug' => 'hard-rock-fm-jakarta']);
        $this->assertFalse(Cache::has(StationSearchService::CACHE_KEY));

        Cache::put(StationSearchService::CACHE_KEY, ['warm'], 300);
        $station->delete();
        $this->assertFalse(Cache::has(StationSearchService::CACHE_KEY));
    }

    public function test_oversized_search_terms_are_capped(): void
    {
        $this->createStation(['name' => 'Hard Rock FM', 'slug' => 'hard-rock-fm']);

        $query = RadioStation::query();
        app(StationSearchService::class)->applyToQuery($query, str_repeat('rock ', 500), enableFuzzyFallback: false);

        $this->assertLessThanOrEqual(60, count($query->getBindings()));
        $this->assertContains('Hard Rock FM', $query->pluck('name')->all());
    }
}
