<?php

namespace Modules\XPet\Http\Controllers;

use App\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\XPet\Http\Requests\XPetCustomBubbleRequest;
use Modules\XPet\Http\Requests\XPetPurchaseRequest;
use Modules\XPet\Http\Requests\XPetRenameRequest;
use Modules\XPet\Http\Requests\XPetUpdateOutfitRequest;
use Modules\XPet\Services\XPetQuestService;
use Modules\XPet\Services\XPetService;

class XPetController extends Controller
{
    public function __construct(
        private readonly XPetService $petService,
        private readonly XPetQuestService $questService
    ) {}

    public function me(Request $request): JsonResponse
    {
        try {
            $data = $this->petService->getPetData((int) $request->user()->id);

            return response()->json(['status' => true, 'data' => $data]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function interact(Request $request): JsonResponse
    {
        try {
            $result = $this->petService->interact((int) $request->user()->id);

            return response()->json(['status' => true, 'data' => $result]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function rename(XPetRenameRequest $request): JsonResponse
    {
        try {
            $data = $this->petService->rename((int) $request->user()->id, (string) $request->validated('name'));

            return response()->json(['status' => true, 'message' => 'Companion renamed successfully', 'data' => $data]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function updateCustomBubble(XPetCustomBubbleRequest $request): JsonResponse
    {
        try {
            $data = $this->petService->updateCustomBubble((int) $request->user()->id, $request->validated('bubble'));

            return response()->json(['status' => true, 'message' => 'Custom speech bubble saved', 'data' => $data]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function updateOutfit(XPetUpdateOutfitRequest $request): JsonResponse
    {
        try {
            $data = $this->petService->updateOutfit((int) $request->user()->id, (array) $request->validated('outfit'));

            return response()->json(['status' => true, 'message' => 'Outfit equipped successfully', 'data' => $data]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function purchase(XPetPurchaseRequest $request): JsonResponse
    {
        try {
            $result = $this->petService->purchaseItem(
                (int) $request->user()->id,
                (string) $request->validated('type'),
                (string) $request->validated('item_key')
            );

            return response()->json(['status' => true, 'data' => $result]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function garden(Request $request): JsonResponse
    {
        try {
            $garden = $this->petService->getGardenPets((int) $request->user()->id);

            return response()->json(['status' => true, 'data' => $garden]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function claimQuest(Request $request): JsonResponse
    {
        if (! $this->petService->isEnabled()) {
            return response()->json(['status' => false, 'message' => 'xPet companion system is currently disabled.'], 403);
        }

        try {
            $result = $this->questService->claimDailyQuest((int) $request->user()->id);

            return response()->json(['status' => true, 'data' => $result]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }
}
