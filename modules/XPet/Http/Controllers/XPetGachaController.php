<?php

namespace Modules\XPet\Http\Controllers;

use App\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\JsonResponse;
use Modules\XPet\Http\Requests\XPetGachaClaimRequest;
use Modules\XPet\Http\Requests\XPetGachaRollRequest;
use Modules\XPet\Http\Requests\XPetGachaSellRequest;
use Modules\XPet\Services\XPetGachaService;
use Modules\XPet\Services\XPetService;

class XPetGachaController extends Controller
{
    public function __construct(
        private readonly XPetGachaService $gachaService,
        private readonly XPetService $petService
    ) {}

    public function roll(XPetGachaRollRequest $request): JsonResponse
    {
        if (! $this->petService->isEnabled()) {
            return response()->json(['status' => false, 'message' => 'xPet companion system is currently disabled.'], 403);
        }

        try {
            $result = $this->gachaService->rollGachaCat(
                (int) $request->user()->id,
                (string) $request->validated('rarity')
            );
            $petData = $this->petService->getPetData((int) $request->user()->id);

            return response()->json([
                'status' => true,
                'data' => [
                    ...$result,
                    'pet' => $petData,
                ],
            ]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function claim(XPetGachaClaimRequest $request): JsonResponse
    {
        if (! $this->petService->isEnabled()) {
            return response()->json(['status' => false, 'message' => 'xPet companion system is currently disabled.'], 403);
        }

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
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function sell(XPetGachaSellRequest $request): JsonResponse
    {
        if (! $this->petService->isEnabled()) {
            return response()->json(['status' => false, 'message' => 'xPet companion system is currently disabled.'], 403);
        }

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
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }
}
