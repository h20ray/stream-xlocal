<?php

declare(strict_types=1);

namespace Modules\Radio\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Radio\Contracts\ProviderContract;
use Modules\Radio\Models\RadioStation;

class SongRequestController extends Controller
{
    /**
     * Get list of requestable songs from AzuraCast for public users.
     */
    public function requestableSongs(int $id): JsonResponse
    {
        $station = RadioStation::public()->findOrFail($id);
        if (! $station->supports_requests || ! $station->api_base_url || ! $station->station_identifier) {
            return response()->json([]);
        }

        $provider = app(ProviderContract::class);
        $songs = $provider->fetchRequestableSongs($station->api_base_url, $station->station_identifier);

        return response()->json($songs);
    }

    /**
     * Submit a song request for public users.
     */
    public function submitRequest(Request $request, int $id): JsonResponse
    {
        $station = RadioStation::public()->findOrFail($id);
        $requestId = $request->input('request_id');

        if (! $station->supports_requests || ! $station->api_base_url || ! $station->station_identifier || ! $requestId) {
            return response()->json(['success' => false, 'error' => 'Requests are disabled or parameters are invalid.'], 400);
        }

        $provider = app(ProviderContract::class);
        $success = $provider->submitSongRequest(
            $station->api_base_url,
            $station->station_identifier,
            $requestId
        );

        return response()->json(['success' => $success]);
    }
}
