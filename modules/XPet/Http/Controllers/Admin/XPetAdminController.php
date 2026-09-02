<?php

namespace Modules\XPet\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Modules\XPet\Http\Requests\Admin\XPetAdminAwardAllRequest;
use Modules\XPet\Http\Requests\Admin\XPetAdminGachaMatrixRequest;
use Modules\XPet\Http\Requests\Admin\XPetAdminQuestSettingsRequest;
use Modules\XPet\Http\Requests\Admin\XPetAdminSettingsRequest;
use Modules\XPet\Http\Requests\Admin\XPetAdminUpdatePetRequest;
use Modules\XPet\Services\XPetAdminService;
use Modules\XPet\Services\XPetGachaService;
use Modules\XPet\Services\XPetQuestService;

class XPetAdminController extends Controller
{
    public function __construct(
        private readonly XPetAdminService $adminService,
        private readonly XPetGachaService $gachaService,
        private readonly XPetQuestService $questService
    ) {}

    public function index(): Response
    {
        Gate::authorize('xpet.manage');

        return Inertia::render('xpet/admin/Index', [
            'initialStats' => $this->adminService->overviewStats(),
            'gachaConfig' => $this->gachaService->getGachaConfig(),
            'questConfig' => [
                'daily_listening_target_seconds' => $this->questService->getDailyListeningTargetSeconds(),
                'daily_listening_reward_coins' => $this->questService->getDailyListeningRewardCoins(),
                'daily_listening_reward_exp' => $this->questService->getDailyListeningRewardExp(),
            ],
            'systemSettings' => [
                'enabled' => filter_var(Setting::get('xpet_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
                'default_bpm' => (int) Setting::get('xpet_default_bpm', '110'),
                'honor_titles' => json_decode((string) Setting::get('xpet_honor_titles_json', '[]'), true) ?: config('xpet.honor_titles', []),
            ],
        ]);
    }

    public function overview(): JsonResponse
    {
        Gate::authorize('xpet.manage');

        try {
            return response()->json([
                'status' => true,
                'data' => $this->adminService->overviewStats(),
            ]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function listeners(Request $request): JsonResponse
    {
        Gate::authorize('xpet.manage');

        try {
            $paginator = $this->adminService->listListeners([
                'search' => (string) $request->input('search', ''),
                'stage' => (string) $request->input('stage', ''),
                'min_streak' => (int) $request->input('min_streak', 0),
                'order_column' => (string) $request->input('order_column', 'total_exp'),
                'order_type' => (string) $request->input('order_type', 'desc'),
                'per_page' => (int) $request->input('per_page', 15),
            ]);

            return response()->json([
                'status' => true,
                'data' => $paginator->items(),
                'meta' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                ],
            ]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function updateListener(XPetAdminUpdatePetRequest $request, int $id): JsonResponse
    {
        Gate::authorize('xpet.manage');

        try {
            $pet = $this->adminService->updateListenerPet($id, $request->validated());

            return response()->json([
                'status' => true,
                'message' => 'Listener companion updated successfully',
                'data' => $pet,
            ]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function resetListener(int $id): JsonResponse
    {
        Gate::authorize('xpet.manage');

        try {
            $pet = $this->adminService->resetListenerPet($id);

            return response()->json([
                'status' => true,
                'message' => 'Listener companion reset to Base Cat successfully',
                'data' => $pet,
            ]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function awardAll(XPetAdminAwardAllRequest $request): JsonResponse
    {
        Gate::authorize('xpet.manage');

        $exp = (int) $request->input('bonus_exp', 0);
        $coins = (int) $request->input('bonus_coins', 0);

        if ($exp === 0 && $coins === 0) {
            return response()->json(['status' => false, 'message' => 'Please provide bonus EXP or Coins.'], 422);
        }

        try {
            $count = $this->adminService->awardAll($exp, $coins);

            return response()->json([
                'status' => true,
                'message' => "Successfully awarded {$exp} EXP and {$coins} Coins to {$count} listener companions.",
            ]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function recalculate(): JsonResponse
    {
        Gate::authorize('xpet.manage');

        try {
            $updated = $this->adminService->recalculateLevels();

            return response()->json([
                'status' => true,
                'message' => "Recalculated all listener companions. {$updated} pet levels were synced.",
            ]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function updateSettings(XPetAdminSettingsRequest $request): JsonResponse
    {
        Gate::authorize('xpet.manage');

        try {
            if ($request->has('enabled')) {
                Setting::set('xpet_enabled', $request->boolean('enabled') ? 'true' : 'false');
            }
            if ($request->has('default_bpm')) {
                Setting::set('xpet_default_bpm', (string) $request->integer('default_bpm', 110));
            }
            if ($request->has('honor_titles') && is_array($request->input('honor_titles'))) {
                $encoded = json_encode($request->input('honor_titles'));
                if ($encoded !== false) {
                    Setting::set('xpet_honor_titles_json', $encoded);
                }
            }

            return response()->json([
                'status' => true,
                'message' => 'System settings updated successfully',
            ]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function updateQuests(XPetAdminQuestSettingsRequest $request): JsonResponse
    {
        Gate::authorize('xpet.manage');

        try {
            Setting::set('xpet_daily_listening_target_seconds', (string) $request->integer('daily_listening_target_seconds', 1200));
            Setting::set('xpet_daily_listening_reward_coins', (string) $request->integer('daily_listening_reward_coins', 25));
            Setting::set('xpet_daily_listening_reward_exp', (string) $request->integer('daily_listening_reward_exp', 50));

            return response()->json([
                'status' => true,
                'message' => 'Daily listening quest parameters updated successfully',
            ]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function updateGachaMatrix(XPetAdminGachaMatrixRequest $request): JsonResponse
    {
        Gate::authorize('xpet.manage');

        try {
            $prices = (array) $request->input('prices', []);
            $refunds = (array) $request->input('refunds', []);

            foreach ($prices as $rarity => $price) {
                Setting::set("xpet_gacha_price_{$rarity}", (string) $price);
            }
            foreach ($refunds as $rarity => $refund) {
                Setting::set("xpet_gacha_refund_{$rarity}", (string) $refund);
            }

            return response()->json([
                'status' => true,
                'message' => 'Adoption Gacha matrix updated successfully',
            ]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }
}
