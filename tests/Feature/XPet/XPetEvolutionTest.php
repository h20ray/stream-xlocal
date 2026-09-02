<?php

namespace Tests\Feature\XPet;

use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\XPet\Models\XPet;
use Modules\XPet\Models\XPetItem;
use Modules\XPet\Services\XPetService;
use Tests\TestCase;

class XPetEvolutionTest extends TestCase
{
    use RefreshDatabase;

    public function test_listening_day_advances_streak_and_awards_exp_and_coins(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        $petService = app(XPetService::class);

        $result = $petService->recordListeningDay($user->id, now()->toDateString());

        $this->assertEquals(1, $result['current_streak']);
        $this->assertEquals(50, $result['exp_gained']);
        $this->assertEquals(25, $result['coins_gained']);

        $pet = XPet::where('user_id', $user->id)->first();
        $this->assertEquals(1, $pet->current_streak);
        $this->assertEquals(50, $pet->total_exp);
    }

    public function test_organic_evolution_triggers_when_reaching_pity_milestone(): void
    {
        $user = User::factory()->create(['role' => UserRole::User]);
        XPetItem::create([
            'name' => 'Calico',
            'item_key' => 'Calico',
            'type' => 'skin',
            'rarity' => 'common',
            'price_coins' => 0,
        ]);

        $pet = XPet::create([
            'user_id' => $user->id,
            'stage' => 'cat',
            'current_streak' => 9, // Milestone max_day for cat -> common is 10
            'last_listening_date' => now()->subDay()->toDateString(),
            'unlocked_skins' => ['Cat'],
        ]);

        $petService = app(XPetService::class);
        $result = $petService->recordListeningDay($user->id, now()->toDateString());

        $this->assertEquals(10, $result['current_streak']);
        $this->assertTrue($result['evolved']);
        $this->assertEquals('common', $result['evolution']['new_stage']);
        $this->assertContains($result['evolution']['new_skin'], ['Calico']);

        $pet->refresh();
        $this->assertEquals('common', $pet->stage);
        $this->assertContains('Calico', $pet->unlocked_skins);
    }
}
