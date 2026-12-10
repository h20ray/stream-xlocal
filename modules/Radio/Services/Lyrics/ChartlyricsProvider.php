<?php

namespace Modules\Radio\Services\Lyrics;

use Illuminate\Support\Facades\Http;
use Modules\Radio\Contracts\LyricsProviderContract;

class ChartlyricsProvider implements LyricsProviderContract
{
    /**
     * Fetch lyrics from Chartlyrics XML API.
     */
    public function fetch(string $title, string $artist, ?string $apiKey = null, ?string $stationSlug = null): ?string
    {
        try {
            $response = Http::connectTimeout(2)
                ->timeout(4)
                ->get('http://api.chartlyrics.com/apiv1.asmx/SearchLyricDirect', [
                    'artist' => $artist,
                    'song' => $title,
                ]);

            if ($response->successful()) {
                $body = $response->body();

                if (preg_match('/<Lyric>(.*?)<\/Lyric>/is', $body, $matches)) {
                    $lyrics = html_entity_decode(trim($matches[1]));

                    return empty($lyrics) ? null : $lyrics;
                }
            }
        } catch (\Throwable) {
            // fail-silent
        }

        return null;
    }
}
