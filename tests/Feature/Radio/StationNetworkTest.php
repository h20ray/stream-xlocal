<?php

namespace Tests\Feature\Radio;

use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Radio\Actions\BuildStationProfileAction;
use Modules\Radio\Models\RadioNetwork;
use Modules\Radio\Models\RadioStation;
use Tests\TestCase;

class StationNetworkTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => UserRole::Admin,
        ]);
    }

    public function test_admin_can_list_and_create_radio_network(): void
    {
        $response = $this->actingAs($this->admin)
            ->postJson(route('admin.radio.networks.store'), [
                'name' => 'Iswara Radio Network',
                'description' => 'Jaringan radio sindikasi nasional Iswara',
                'website' => 'https://iswara.test',
            ]);

        $response->assertStatus(201);
        $response->assertJsonPath('data.name', 'Iswara Radio Network');
        $response->assertJsonPath('data.slug', 'iswara-radio-network');

        $this->assertDatabaseHas('radio_networks', [
            'name' => 'Iswara Radio Network',
            'slug' => 'iswara-radio-network',
        ]);

        $listResponse = $this->actingAs($this->admin)
            ->getJson(route('admin.radio.networks.index'));

        $listResponse->assertOk();
        $listResponse->assertJsonCount(1, 'data');
    }

    public function test_station_can_be_assigned_to_network_and_flagship_parent(): void
    {
        $network = RadioNetwork::create([
            'name' => 'Prambors Network',
            'slug' => 'prambors-network',
        ]);

        $station = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Prambors Jakarta',
            'slug' => 'prambors-jakarta',
            'frequency' => '102.2 FM',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://stream.prambors.test/live',
            'network_id' => $network->id,
            'is_network_parent' => true,
        ]);

        $this->assertDatabaseHas('radio_stations', [
            'id' => $station->id,
            'network_id' => $network->id,
            'is_network_parent' => 1,
        ]);

        $this->assertTrue($station->network->is($network));
        $this->assertTrue($station->is_network_parent);
    }

    public function test_station_profile_returns_network_sibling_stations(): void
    {
        $network = RadioNetwork::create([
            'name' => 'Iswara Network',
            'slug' => 'iswara-network',
        ]);

        $flagship = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Iswara FM Jakarta',
            'slug' => 'iswara-fm-jakarta',
            'frequency' => '101.4 FM',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://stream.iswara.test/jkt',
            'network_id' => $network->id,
            'is_network_parent' => true,
        ]);

        $semarang = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Iswara FM Semarang',
            'slug' => 'iswara-fm-semarang',
            'frequency' => '96.0 FM',
            'city' => 'Semarang',
            'country' => 'Indonesia',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://stream.iswara.test/smg',
            'network_id' => $network->id,
            'is_network_parent' => false,
        ]);

        $surabaya = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Iswara FM Surabaya',
            'slug' => 'iswara-fm-surabaya',
            'frequency' => '99.4 FM',
            'city' => 'Surabaya',
            'country' => 'Indonesia',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://stream.iswara.test/sby',
            'network_id' => $network->id,
            'is_network_parent' => false,
        ]);

        $request = request();
        $action = new BuildStationProfileAction;

        // When viewing Semarang station, Jakarta (flagship) and Surabaya should appear in network stations
        $props = $action->handle($semarang, $request);

        $this->assertNotNull($props['network']);
        $this->assertSame('Iswara Network', $props['network']['name']);
        $this->assertSame(3, $props['network']['total_stations']);
        $this->assertCount(2, $props['network']['stations']);

        // Flagship station should rank first
        $this->assertSame($flagship->id, $props['network']['stations'][0]['id']);
        $this->assertTrue($props['network']['stations'][0]['is_network_parent']);
        $this->assertSame('101.4 FM', $props['network']['stations'][0]['frequency']);
    }

    public function test_station_without_network_returns_null_network_in_profile(): void
    {
        $independentStation = RadioStation::create([
            'provider' => 'manual',
            'name' => 'Solo Independent Radio',
            'slug' => 'solo-independent-radio',
            'city' => 'Surakarta',
            'country' => 'Indonesia',
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://stream.solo.test/live',
        ]);

        $request = request();
        $action = new BuildStationProfileAction;
        $props = $action->handle($independentStation, $request);

        $this->assertNull($props['network']);
    }
}
