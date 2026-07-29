<?php

namespace Modules\Radio\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Modules\Radio\Actions\DiscoverStationAction;
use Modules\Radio\Actions\ValidateStationAction;
use Modules\Radio\Http\Requests\Admin\DiscoverRequest;
use Modules\Radio\Http\Requests\Admin\ValidateRequest;

class StationDiscoveryController extends Controller
{
    /**
     * Trigger background automatic station discovery.
     */
    public function discover(DiscoverRequest $request, DiscoverStationAction $action): JsonResponse
    {
        $token = $action->handle($request->input('url'), $request->input('provider'));

        return response()->json(['token' => $token, 'status' => 'pending']);
    }

    /**
     * Check discovery background status.
     */
    public function checkDiscoveryStatus(string $token): JsonResponse
    {
        $state = Cache::get("radio:discovery:{$token}");
        if (! $state) {
            return response()->json(['status' => 'failed', 'error' => 'Discovery session expired or not found.'], 404);
        }

        return response()->json($state);
    }

    /**
     * Trigger background URL validation.
     */
    public function validateStation(ValidateRequest $request, ValidateStationAction $action): JsonResponse
    {
        $token = $action->handle($request->input('url'), $request->input('provider'));

        return response()->json(['token' => $token, 'status' => 'pending']);
    }

    /**
     * Check validation background status.
     */
    public function checkValidationStatus(string $token): JsonResponse
    {
        $state = Cache::get("radio:validation:{$token}");
        if (! $state) {
            return response()->json(['status' => 'failed', 'error' => 'Validation session expired or not found.'], 404);
        }

        return response()->json($state);
    }
}
