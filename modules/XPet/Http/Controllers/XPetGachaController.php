<?php

namespace Modules\XPet\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Reward\Exceptions\InsufficientCoinsException;
use Modules\XPet\Http\Requests\XPetGachaClaimRequest;
use Modules\XPet\Http\Requests\XPetGachaRollRequest;
use Modules\XPet\Http\Requests\XPetGachaSellRequest;
use Modules\XPet\Services\XPetGachaService;
use Modules\XPet\Services\XPetService;
use RuntimeException;

class XPetGachaController extends Controller
{
    public function __construct(
        private readonly XPetGachaService $gachaService,
        private readonly XPetService $petService
    ) {}

    public function roll(XPetGachaRollRequest $request): JsonResponse
    {
        try {
            $result = $this->gachaService->rollGachaCat(
                (int) $request->user()->id,
                (string) $request->validated('rarity'),
                (int) $request->validated('count', 1),
                (bool) $request->validated('auto_sell_duplicates', false)
            );
            $petData = $this->petService->getPetData((int) $request->user()->id);

            return response()->json([
                'status' => true,
                'data' => [
                    ...$result,
                    'pet' => $petData,
                ],
            ]);
        } catch (InsufficientCoinsException|RuntimeException $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function claim(XPetGachaClaimRequest $request): JsonResponse
    {
        try {
            $result = $this->gachaService->claimGachaCat(
                (int) $request->user()->id,
                (string) $request->validated('skin'),
                (bool) $request->validated('equip_now', true)
            );
            $petData = $this->petService->getPetData((int) $request->user()->id);

            if (! $result['success']) {
                return response()->json([
                    'status' => false,
                    'message' => $result['message'],
                ], 422);
            }

            return response()->json([
                'status' => true,
                'message' => $result['message'],
                'data' => [
                    'pet' => $petData,
                ],
            ]);
        } catch (InsufficientCoinsException|RuntimeException $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function sell(XPetGachaSellRequest $request): JsonResponse
    {
        try {
            $result = $this->gachaService->sellGachaCat(
                (int) $request->user()->id,
                (string) $request->validated('rarity'),
                (string) $request->validated('skin')
            );
            $petData = $this->petService->getPetData((int) $request->user()->id);

            return response()->json([
                'status' => true,
                'message' => $result['message'],
                'data' => [
                    'refund_coins' => $result['refund_coins'],
                    'pet' => $petData,
                ],
            ]);
        } catch (InsufficientCoinsException|RuntimeException $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function sellAll(Request $request): JsonResponse
    {
        try {
            $result = $this->gachaService->sellAllDuplicates((int) $request->user()->id);
            $petData = $this->petService->getPetData((int) $request->user()->id);

            return response()->json([
                'status' => true,
                'data' => [
                    'sold_count' => $result['sold_count'],
                    'coins_refunded' => $result['coins_refunded'],
                    'pet' => $petData,
                ],
            ]);
        } catch (InsufficientCoinsException|RuntimeException $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }
}
