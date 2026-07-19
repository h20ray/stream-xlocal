<?php

namespace Modules\Radio\Services\Lyrics;

use Illuminate\Support\Facades\Storage;
use Modules\Radio\Contracts\LyricsProviderContract;

class XLocalProvider implements LyricsProviderContract
{
    /**
     * Fetch lyrics locally from uploaded .lrc files.
     */
    public function fetch(string $title, string $artist, ?string $apiKey = null): ?string
    {
        try {
            $files = Storage::disk('local')->files('lyrics/lrc');
            if (empty($files)) {
                return null;
            }

            $searchArtist = $this->cleanString($artist);
            $searchTitle = $this->cleanTitle($title);

            foreach ($files as $file) {
                if (pathinfo($file, PATHINFO_EXTENSION) !== 'lrc') {
                    continue;
                }

                $filename = pathinfo($file, PATHINFO_FILENAME);
                $cleanedFilename = $this->cleanTitle($filename);

                // Scenario 1: Filename contains both artist and title (e.g. "Pharrell Williams - Happy.lrc")
                if (str_contains($cleanedFilename, $searchArtist) && str_contains($cleanedFilename, $searchTitle)) {
                    return Storage::disk('local')->get($file);
                }

                // Scenario 2: Filename is just the title (e.g. "Happy.lrc")
                if ($cleanedFilename === $searchTitle) {
                    return Storage::disk('local')->get($file);
                }
            }
        } catch (\Throwable) {
            // fail-silent
        }

        return null;
    }

    protected function cleanTitle(string $title): string
    {
        // Remove content in parenthesis/brackets, e.g. (From "Despicable Me 2"), (feat. X), [Radio Edit]
        $title = preg_replace('/\s*[\(\[][^\)\]]*[\)\]]/u', '', $title) ?? $title;
        // Remove common suffixes after dash
        $title = preg_replace('/\s*-\s*(radio edit|remaster|live|original mix|single version|instrumental|acoustic|mono|stereo|edit).*/i', '', $title) ?? $title;

        return $this->cleanString($title);
    }

    protected function cleanString(string $value): string
    {
        $value = mb_strtolower(trim($value));
        // Remove spaces, punctuation, special chars
        $value = preg_replace('/[^a-z0-9]/', '', $value) ?? $value;

        return $value;
    }
}
