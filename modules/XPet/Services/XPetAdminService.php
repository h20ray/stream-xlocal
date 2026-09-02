<?php

namespace Modules\XPet\Services;

use App\Models\Setting;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Modules\Reward\Services\XLocalRewardCurrencyService;
use Modules\XPet\Models\XPet;
use Modules\XPet\Models\XPetItem;

class XPetAdminService
{
    public function __construct(
        private readonly XPetGrowthService $growthService,
        private readonly XLocalRewardCurrencyService $currencyService
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function overviewStats(): array
    {
        $totalPets = XPet::count();
        $activeStreaks = XPet::where('current_streak', '>', 0)->count();
        $avgStreak = $totalPets > 0 ? round((float) XPet::avg('current_streak'), 1) : 0.0;
        $avgLevel = $totalPets > 0 ? round((float) XPet::avg('level'), 1) : 0.0;

        $stageDistribution = XPet::select('stage', DB::raw('count(*) as count'))
            ->groupBy('stage')
            ->pluck('count', 'stage')
            ->toArray();

        $pets = XPet::with(['user:id,name,email'])
            ->orderByDesc('current_streak')
            ->orderByDesc('total_exp')
            ->limit(5)
            ->get();

        $topStreaks = [];
        foreach ($pets as $p) {
            $user = $p->user;
            $topStreaks[] = [
                'id' => $p->id,
                'user_id' => $p->user_id,
                'user_name' => $user ? $user->name : 'Unknown',
                'user_email' => $user ? $user->email : '',
                'pet_name' => $p->pet_name,
                'current_streak' => $p->current_streak,
                'longest_streak' => $p->longest_streak,
                'level' => $p->level,
                'stage' => $p->stage,
                'flame_tier' => $p->flame_tier,
                'outfits' => $p->outfits,
            ];
        }

        $totalCosmetics = XPetItem::count();
        $customCosmetics = XPetItem::where('is_custom', true)->count();

        $isEnabled = filter_var(Setting::get('xpet_enabled', 'true'), FILTER_VALIDATE_BOOLEAN);

        return [
            'is_enabled' => $isEnabled,
            'total_pets' => $totalPets,
            'active_streaks' => $activeStreaks,
            'avg_streak' => $avgStreak,
            'avg_level' => $avgLevel,
            'stage_distribution' => $stageDistribution,
            'top_streaks' => $topStreaks,
            'total_cosmetics' => $totalCosmetics,
            'custom_cosmetics' => $customCosmetics,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, XPet>
     */
    public function listListeners(array $filters): LengthAwarePaginator
    {
        $query = XPet::with(['user:id,name,email']);

        if (! empty($filters['search'])) {
            $search = (string) $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('pet_name', 'like', "%{$search}%")
                    ->orWhere('custom_bubble', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        if (! empty($filters['stage'])) {
            $query->where('stage', (string) $filters['stage']);
        }

        if (! empty($filters['min_streak'])) {
            $query->where('current_streak', '>=', (int) $filters['min_streak']);
        }

        $allowedColumns = ['current_streak', 'longest_streak', 'total_exp', 'level', 'created_at', 'last_listening_date'];
        $orderColumn = in_array($filters['order_column'] ?? '', $allowedColumns, true) ? (string) $filters['order_column'] : 'total_exp';
        $orderType = ($filters['order_type'] ?? '') === 'asc' ? 'asc' : 'desc';

        $query->orderBy($orderColumn, $orderType)->orderBy('id', 'desc');

        $perPage = min(100, max(5, (int) ($filters['per_page'] ?? 15)));

        return $query->paginate($perPage);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateListenerPet(int $id, array $attributes): XPet
    {
        $pet = XPet::findOrFail($id);

        if (array_key_exists('pet_name', $attributes) && $attributes['pet_name'] !== null && $attributes['pet_name'] !== '') {
            $pet->pet_name = trim((string) $attributes['pet_name']);
        }
        if (array_key_exists('custom_bubble', $attributes)) {
            $pet->custom_bubble = $attributes['custom_bubble'] !== null && $attributes['custom_bubble'] !== '' ? trim((string) $attributes['custom_bubble']) : null;
        }
        if (array_key_exists('current_streak', $attributes)) {
            $pet->current_streak = (int) $attributes['current_streak'];
            $pet->longest_streak = max($pet->longest_streak, $pet->current_streak);
        }
        if (array_key_exists('longest_streak', $attributes)) {
            $pet->longest_streak = (int) $attributes['longest_streak'];
        }
        if (array_key_exists('total_exp', $attributes)) {
            $pet->total_exp = (int) $attributes['total_exp'];
            $pet->level = XPet::calculateLevel($pet->total_exp);
        }
        if (array_key_exists('special_title', $attributes)) {
            $pet->special_title = $attributes['special_title'] !== null && $attributes['special_title'] !== '' ? trim((string) $attributes['special_title']) : null;
        }
        if (array_key_exists('stage', $attributes) && $attributes['stage'] !== null && $attributes['stage'] !== '') {
            $pet->stage = (string) $attributes['stage'];
        }
        if (array_key_exists('is_hidden_from_garden', $attributes)) {
            $pet->is_hidden_from_garden = (bool) $attributes['is_hidden_from_garden'];
        }
        if (array_key_exists('unlocked_skins', $attributes)) {
            $pet->unlocked_skins = (array) $attributes['unlocked_skins'];
        } else {
            $this->growthService->ensureSkinsForStage($pet, $pet->stage);
        }
        if (array_key_exists('outfits', $attributes)) {
            $pet->outfits = (array) $attributes['outfits'];
        }
        if (array_key_exists('skin', $attributes) && ! empty($attributes['skin'])) {
            $skinName = trim((string) $attributes['skin']);
            $outfits = $pet->outfits ?? [];
            $outfits['skin'] = $skinName;
            $pet->outfits = $outfits;

            $unlocked = (array) ($pet->unlocked_skins ?? ['Cat']);
            if (! in_array($skinName, $unlocked, true)) {
                $unlocked[] = $skinName;
                $pet->unlocked_skins = array_values($unlocked);
            }
        }

        $pet->save();

        return $pet;
    }

    public function resetListenerPet(int $id): XPet
    {
        $pet = XPet::findOrFail($id);
        $pet->stage = XPet::STAGE_CAT;
        $pet->level = 1;
        $pet->total_exp = 0;
        $pet->current_streak = 0;
        $pet->outfits = ['skin' => 'Cat', 'hat' => null, 'emote' => null];
        $pet->unlocked_skins = ['Cat'];
        $pet->unlocked_accessories = [];
        $pet->unlocked_emotes = [];
        $pet->gacha_duplicates = [];
        $pet->special_title = null;
        $pet->custom_bubble = null;
        $pet->save();

        return $pet;
    }

    /**
     * Award bonus festive Coins and EXP to all active listener companions.
     */
    public function awardAll(int $exp, int $coins): int
    {
        $count = XPet::count();
        if ($count === 0) {
            return 0;
        }

        return DB::transaction(function () use ($exp, $coins, $count) {
            if ($exp > 0) {
                XPet::query()->increment('total_exp', $exp);
            }

            if ($coins > 0) {
                XPet::chunk(100, function ($pets) use ($coins) {
                    foreach ($pets as $pet) {
                        $refId = "xpet:festive:drop:{$pet->user_id}:".now()->timestamp;
                        $this->currencyService->credit(
                            userId: (int) $pet->user_id,
                            amount: $coins,
                            type: 'xpet_festive_award',
                            source: 'xpet_admin_festive_drop',
                            referenceId: $refId,
                            metadata: ['coins' => $coins]
                        );
                    }
                });
            }

            if ($exp > 0) {
                $this->recalculateLevels();
            }

            return $count;
        });
    }

    /**
     * Recalculate level thresholds for all pets.
     */
    public function recalculateLevels(): int
    {
        $updated = 0;
        XPet::chunk(100, function ($pets) use (&$updated) {
            foreach ($pets as $pet) {
                $newLevel = XPet::calculateLevel($pet->total_exp);
                if ($pet->level !== $newLevel) {
                    $pet->level = $newLevel;
                    $pet->save();
                    $updated++;
                }
            }
        });

        return $updated;
    }
}
