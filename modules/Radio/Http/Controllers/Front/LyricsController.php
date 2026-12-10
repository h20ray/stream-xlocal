<?php

declare(strict_types=1);

namespace Modules\Radio\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Services\Lyrics\LyricsService;

class LyricsController extends Controller
{
    public function __construct(
        protected LyricsService $lyricsService
    ) {}

    /**
     * On-demand lyrics endpoint.
     *
     * Returns cached lyrics immediately when available. If the cache misses,
     * fetches from the configured provider, persists to the cache, and returns.
     */
    public function lyrics(Request $request, string $id): JsonResponse
    {
        $station = RadioStation::public()
            ->where(function ($q) use ($id) {
                if (is_numeric($id)) {
                    $q->where('id', (int) $id);
                }
                $q->orWhere('slug', $id)
                    ->orWhere('custom_slug', $id);
            })
            ->first();

        if (! $station) {
            return response()->json(['lyrics' => null, 'error' => 'Station not found'], 404);
        }

        if (! ($station->settings_json['lyrics_enabled'] ?? false)) {
            return response()->json(['lyrics' => null, 'error' => 'Lyrics disabled for this station'], 403);
        }

        $title = trim((string) $request->input('title', ''));
        $artist = trim((string) $request->input('artist', ''));

        if ($title === '' || $artist === '') {
            return response()->json(['lyrics' => null, 'error' => 'Missing title or artist'], 422);
        }

        $force = false;
        if ($request->boolean('force')) {
            if ($request->user() !== null) {
                $force = true;
            } else {
                $forceKey = 'radio:lyrics:force:'.md5(($request->ip() ?? 'unknown').'|'.$station->id.'|'.$title.'|'.$artist);
                $force = Cache::add($forceKey, true, 15);
            }
        }
        $result = $this->lyricsService->getLyricsWithSource($station, $title, $artist, $force);

        return response()->json([
            'lyrics' => $result['lyrics'],
            'lyrics_source' => $result['source'],
        ]);
    }
}
