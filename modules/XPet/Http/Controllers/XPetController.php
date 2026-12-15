<?php

namespace Modules\XPet\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Reward\Exceptions\InsufficientCoinsException;
use Modules\XPet\Http\Requests\XPetClaimQuestRequest;
use Modules\XPet\Http\Requests\XPetCustomBubbleRequest;
use Modules\XPet\Http\Requests\XPetHatchRequest;
use Modules\XPet\Http\Requests\XPetPurchaseRequest;
use Modules\XPet\Http\Requests\XPetRenameRequest;
use Modules\XPet\Http\Requests\XPetUpdateOutfitRequest;
use Modules\XPet\Services\XPetQuestService;
use Modules\XPet\Services\XPetService;
use RuntimeException;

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
        } catch (InsufficientCoinsException|RuntimeException $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function hatch(XPetHatchRequest $request): JsonResponse
    {
        try {
            $petName = $request->validated('pet_name');
            $result = $this->petService->hatch(
                (int) $request->user()->id,
                $petName !== null ? (string) $petName : null
            );

            return response()->json(['status' => true, 'data' => $result]);
        } catch (InsufficientCoinsException|RuntimeException $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function acknowledgeEvolution(Request $request): JsonResponse
    {
        try {
            $result = $this->petService->acknowledgeEvolution((int) $request->user()->id);

            return response()->json(['status' => true, 'data' => $result]);
        } catch (InsufficientCoinsException|RuntimeException $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function interact(Request $request): JsonResponse
    {
        try {
            $result = $this->petService->interact((int) $request->user()->id);

            return response()->json(['status' => true, 'data' => $result]);
        } catch (InsufficientCoinsException|RuntimeException $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function rename(XPetRenameRequest $request): JsonResponse
    {
        try {
            $data = $this->petService->rename((int) $request->user()->id, (string) $request->validated('name'));

            return response()->json(['status' => true, 'message' => 'Companion renamed successfully', 'data' => $data]);
        } catch (InsufficientCoinsException|RuntimeException $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function updateCustomBubble(XPetCustomBubbleRequest $request): JsonResponse
    {
        try {
            $data = $this->petService->updateCustomBubble((int) $request->user()->id, $request->validated('bubble'));

            return response()->json(['status' => true, 'message' => 'Custom speech bubble saved', 'data' => $data]);
        } catch (InsufficientCoinsException|RuntimeException $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function updateOutfit(XPetUpdateOutfitRequest $request): JsonResponse
    {
        try {
            $data = $this->petService->updateOutfit((int) $request->user()->id, (array) $request->validated('outfit'));

            return response()->json(['status' => true, 'message' => 'Outfit equipped successfully', 'data' => $data]);
        } catch (InsufficientCoinsException|RuntimeException $e) {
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
        } catch (InsufficientCoinsException|RuntimeException $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function garden(Request $request): JsonResponse
    {
        try {
            $garden = $this->petService->getGardenPets((int) $request->user()->id);

            return response()->json(['status' => true, 'data' => $garden]);
        } catch (InsufficientCoinsException|RuntimeException $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function claimQuest(XPetClaimQuestRequest $request): JsonResponse
    {
        try {
            $userId = (int) $request->user()->id;
            $this->petService->getOrCreatePet($userId);

            $tier = $request->validated('tier');
            $result = $this->questService->claimDailyQuest(
                $userId,
                $tier !== null ? (string) $tier : null
            );

            return response()->json([
                'status' => true,
                'data' => [
                    ...$result,
                    'pet' => $this->petService->getPetData($userId),
                ],
            ]);
        } catch (InsufficientCoinsException|RuntimeException $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }
}
