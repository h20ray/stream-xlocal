<?php

namespace Modules\Radio\Services\Lyrics;

use Illuminate\Support\Facades\Http;
use Modules\Radio\Contracts\LyricsProviderContract;

class GeniusLyricsProvider implements LyricsProviderContract
{
    /**
     * Fetch lyrics from Genius API and parse HTML.
     */
    public function fetch(string $title, string $artist, ?string $apiKey = null, ?string $stationSlug = null): ?string
    {
        if (empty($apiKey)) {
            return null;
        }

        try {
            $query = trim("{$artist} {$title}");
            $response = Http::connectTimeout(2)
                ->timeout(4)
                ->withToken($apiKey)
                ->get('https://api.genius.com/search', [
                    'q' => $query,
                ]);

            if ($response->successful()) {
                $data = $response->json();
                $hits = $data['response']['hits'] ?? [];

                if (! empty($hits)) {
                    $songUrl = $hits[0]['result']['url'] ?? null;

                    if ($songUrl) {
                        // Retrieve public HTML page and extract lyrics block
                        $htmlResponse = Http::connectTimeout(2)->timeout(4)->get($songUrl);
                        if ($htmlResponse->successful()) {
                            $html = $htmlResponse->body();
                            // Standard scraping regex for Genius lyrics containers
                            if (preg_match_all('/<div[^>]*class="[^"]*Lyrics__Container[^"]*"[^>]*>(.*?)<\/div>/is', $html, $matches)) {
                                $lyrics = implode("\n", array_map(function ($block) {
                                    $block = preg_replace('/<br\s*\/?>/i', "\n", $block);

                                    return strip_tags($block);
                                }, $matches[1]));

                                return empty(trim($lyrics)) ? null : trim($lyrics);
                            }
                        }
                    }
                }
            }
        } catch (\Throwable) {
            // fail-silent
        }

        return null;
    }
}
