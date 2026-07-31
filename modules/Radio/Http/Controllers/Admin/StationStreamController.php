<?php

namespace Modules\Radio\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Modules\Radio\Contracts\ProviderContract;
use Modules\Radio\Http\Resources\SongHistoryResource;
use Modules\Radio\Models\RadioMetadataCache;
use Modules\Radio\Models\RadioStation;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StationStreamController extends Controller
{
    public function __construct(
        protected ProviderContract $provider,
    ) {}

    public function requestableSongs(int $id): JsonResponse
    {
        $station = RadioStation::findOrFail($id);
        if (! $station->supports_requests || ! $station->api_base_url || ! $station->station_identifier) {
            return response()->json([]);
        }

        $songs = $this->provider->fetchRequestableSongs($station->api_base_url, $station->station_identifier);

        return response()->json($songs);
    }

    public function submitRequest(Request $request, int $id): JsonResponse
    {
        $station = RadioStation::findOrFail($id);
        $requestId = $request->input('request_id');

        if (! $station->supports_requests || ! $station->api_base_url || ! $station->station_identifier || ! $requestId) {
            return response()->json(['success' => false, 'error' => 'Requests are disabled or parameters are invalid.'], 400);
        }

        $success = $this->provider->submitSongRequest(
            $station->api_base_url,
            $station->station_identifier,
            $requestId
        );

        return response()->json(['success' => $success]);
    }

    public function songHistory(int $id): JsonResponse
    {
        $station = RadioStation::findOrFail($id);
        $history = $station->songHistory()->latest('played_at')->take(50)->get();

        return response()->json(SongHistoryResource::collection($history));
    }

    public function stream(int $id): StreamedResponse|JsonResponse
    {
        if (session()->isStarted()) {
            session()->save();
        }

        if (php_sapi_name() === 'cli-server') {
            $dbCache = RadioMetadataCache::find($id);
            $station = RadioStation::find($id);

            return response()->json([
                'song' => $dbCache->title ?? 'Unknown',
                'artist' => $dbCache->artist ?? 'Unknown',
                'listeners' => $dbCache->listeners ?? 0,
                'artwork_url' => $dbCache->artwork_url ?? null,
                'health' => $station?->health_status,
                'updated_at' => $dbCache->updated_at?->toIso8601String() ?? now()->toIso8601String(),
            ]);
        }

        return new StreamedResponse(function () use ($id) {
            set_time_limit(0);
            ignore_user_abort(true);

            echo ":ok\n\n";
            if (ob_get_level() > 0) {
                ob_flush();
            }
            flush();

            $lastUpdate = null;
            $maxIterations = 60;
            $iterations = 0;

            while (true) {
                if (connection_aborted() || $iterations++ >= $maxIterations) {
                    break;
                }

                $data = Cache::get("radio:{$id}:metadata");

                if (! $data) {
                    $dbCache = RadioMetadataCache::find($id);
                    $station = RadioStation::find($id);

                    if ($dbCache && $station) {
                        $data = [
                            'song' => $dbCache->title ?? 'Unknown',
                            'artist' => $dbCache->artist ?? 'Unknown',
                            'listeners' => $dbCache->listeners,
                            'artwork_url' => $dbCache->artwork_url,
                            'health' => $station->health_status,
                            'updated_at' => $dbCache->updated_at?->toIso8601String() ?? now()->toIso8601String(),
                            'played_at' => null,
                            'duration' => null,
                        ];
                        Cache::put("radio:{$id}:metadata", $data, config('radio.cache_ttl', 3));
                    }
                }

                if (! $data) {
                    echo ": station {$id} offline\n\n";
                    if (ob_get_level() > 0) {
                        ob_flush();
                    }
                    flush();
                    sleep(5);

                    continue;
                }

                if ($lastUpdate === null || $data['updated_at'] !== $lastUpdate) {
                    echo 'data: '.json_encode($data)."\n\n";
                    if (ob_get_level() > 0) {
                        ob_flush();
                    }
                    flush();
                    $lastUpdate = $data['updated_at'];
                } elseif ($iterations % 15 === 0) {
                    echo ":keepalive\n\n";
                    if (ob_get_level() > 0) {
                        ob_flush();
                    }
                    flush();
                }

                sleep(1);
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no',
        ]);
    }
}
