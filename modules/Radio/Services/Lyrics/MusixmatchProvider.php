<?php

namespace Modules\Radio\Services\Lyrics;

use Illuminate\Support\Facades\Http;
use Modules\Radio\Contracts\LyricsProviderContract;

/**
 * Fetches lyrics via the lewdhutao Musixmatch proxy API.
 *
 * The proxy handles rate-limiting and authentication with Musixmatch
 * internally, so no API key is required on our end.
 */
class MusixmatchProvider implements LyricsProviderContract
{
    private const ENDPOINT = 'https://lyrics.lewdhutao.my.eu.org/v2/musixmatch/lyrics';

    private const TIMEOUT = 4;

    private const CONNECT_TIMEOUT = 2;

    /**
     * Fetch lyrics for the given track.
     */
    public function fetch(string $title, string $artist, ?string $apiKey = null, ?string $stationSlug = null): ?string
    {
        try {
            $response = Http::connectTimeout(self::CONNECT_TIMEOUT)
                ->timeout(self::TIMEOUT)
                ->acceptJson()
                ->withHeaders(['User-Agent' => 'StreamXLocal/1.0'])
                ->get(self::ENDPOINT, [
                    'title' => $title,
                    'artist' => $artist,
                ]);

            if (! $response->successful()) {
                return null;
            }

            $json = $response->json();

            $lyrics = $json['data']['lyrics'] ?? null;

            if (! is_string($lyrics) || trim($lyrics) === '') {
                return null;
            }

            return trim($lyrics);
        } catch (\Throwable) {
            // fail-silent — upstream may be unavailable
        }

        return null;
    }
}
