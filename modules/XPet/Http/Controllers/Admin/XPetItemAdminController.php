<?php

namespace Modules\XPet\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Modules\XPet\Http\Requests\Admin\XPetAdminItemRequest;
use Modules\XPet\Models\XPet;
use Modules\XPet\Models\XPetItem;

class XPetItemAdminController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('xpet.manage');

        try {
            $query = XPetItem::query();

            if ($request->filled('type')) {
                $query->where('type', (string) $request->input('type'));
            }
            if ($request->filled('rarity')) {
                $query->where('rarity', (string) $request->input('rarity'));
            }
            if ($request->filled('search')) {
                $search = (string) $request->input('search');
                $query->where('name', 'like', "%{$search}%");
            }

            $perPage = min(100, max(5, (int) ($request->input('per_page', 20))));
            $items = $query->orderBy('type')->orderBy('name')->paginate($perPage);

            return response()->json([
                'status' => true,
                'data' => $items->items(),
                'meta' => [
                    'current_page' => $items->currentPage(),
                    'last_page' => $items->lastPage(),
                    'per_page' => $items->perPage(),
                    'total' => $items->total(),
                ],
            ]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function store(XPetAdminItemRequest $request): JsonResponse
    {
        Gate::authorize('xpet.manage');

        try {
            $item = XPetItem::create($request->validated());

            return response()->json([
                'status' => true,
                'message' => 'Cosmetic item created successfully',
                'data' => $item,
            ]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function update(XPetAdminItemRequest $request, int $id): JsonResponse
    {
        Gate::authorize('xpet.manage');

        try {
            $item = XPetItem::findOrFail($id);
            $item->update($request->validated());

            return response()->json([
                'status' => true,
                'message' => 'Cosmetic item updated successfully',
                'data' => $item,
            ]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        Gate::authorize('xpet.manage');

        try {
            $item = XPetItem::findOrFail($id);
            $name = $item->name;

            $referenced = XPet::query()
                ->where(function ($q) use ($name) {
                    // Item may appear as a JSON string value in these columns.
                    foreach (['outfits', 'unlocked_skins', 'unlocked_accessories', 'unlocked_emotes'] as $column) {
                        $q->orWhereRaw('JSON_SEARCH('.$column.', "one", ?) IS NOT NULL', [$name]);
                    }

                    // In gacha_duplicates the item name is the JSON key, not a value.
                    $q->orWhereRaw('JSON_CONTAINS(JSON_KEYS(gacha_duplicates), JSON_QUOTE(?))', [$name]);
                })
                ->exists();

            if ($referenced) {
                return response()->json(['status' => false, 'message' => 'Cannot delete item that is currently in use.'], 422);
            }

            $item->delete();

            return response()->json([
                'status' => true,
                'message' => 'Cosmetic item removed successfully',
            ]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }
}
