<?php

namespace Modules\Radio\Services\Artwork;

use Illuminate\Support\Facades\Http;
use Modules\Radio\Contracts\ArtworkResolverContract;

class ItunesArtworkResolver implements ArtworkResolverContract
{
    /**
     * Resolve the artwork URL using iTunes search API.
     */
    public function resolve(string $title, string $artist): ?string
    {
        try {
            $term = trim("{$artist} {$title}");
            if (empty($term)) {
                return null;
            }

            $response = Http::timeout(4)
                ->get('https://itunes.apple.com/search', [
                    'term' => $term,
                    'entity' => 'song',
                    'limit' => 1,
                ]);

            if ($response->successful()) {
                $data = $response->json();
                $results = $data['results'] ?? [];

                if (! empty($results)) {
                    $artworkUrl = $results[0]['artworkUrl100'] ?? null;

                    if ($artworkUrl) {
                        // Replace 100x100 size suffix with 600x600 for premium high-resolution cover arts
                        return str_replace('100x100bb.jpg', '600x600bb.jpg', $artworkUrl);
                    }
                }
            }
        } catch (\Throwable) {
            // fail-silent
        }

        return null;
    }
}
