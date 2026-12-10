<?php

namespace Modules\Radio\Services\Lyrics;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Modules\Radio\Contracts\LyricsProviderContract;

class XLocalProvider implements LyricsProviderContract
{
    /**
     * Fetch lyrics locally from uploaded .lrc files or mirror from production if missing locally.
     */
    public function fetch(string $title, string $artist, ?string $apiKey = null, ?string $stationSlug = null): ?string
    {
        $local = $this->findLocalLyrics($title, $artist);
        if ($local !== null) {
            return $local;
        }

        // Production Storage Mirroring:
        // If missing in local storage, attempt to mirror lyrics from production (same as banners and images)
        $prodUrl = config('filesystems.production_storage_url');
        if (! empty($prodUrl) && ! empty($stationSlug)) {
            $lyrics = $this->fetchFromProductionMirror((string) $prodUrl, $stationSlug, $title, $artist);
            if ($lyrics !== null) {
                return $lyrics;
            }
        }

        return null;
    }

    public const LRC_INDEX_CACHE_KEY = 'radio:lyrics:lrc_files_index';

    /**
     * Invalidate the cached local .lrc file index (call after upload/delete).
     */
    public static function flushLocalIndex(): void
    {
        Cache::forget(self::LRC_INDEX_CACHE_KEY);
    }

    /**
     * Scan the locally uploaded .lrc library for a matching file.
     */
    public function findLocalLyrics(string $title, string $artist): ?string
    {
        try {
            $searchArtist = $this->cleanString($artist);
            $searchTitle = $this->cleanTitle($title);

            if ($searchTitle === '') {
                return null;
            }

            $files = app()->environment('testing')
                ? Storage::disk('local')->files('lyrics/lrc')
                : Cache::remember(
                    self::LRC_INDEX_CACHE_KEY,
                    60,
                    fn (): array => Storage::disk('local')->files('lyrics/lrc'),
                );

            if (! empty($files)) {
                foreach ($files as $file) {
                    if (strtolower(pathinfo($file, PATHINFO_EXTENSION)) !== 'lrc') {
                        continue;
                    }

                    $filename = pathinfo($file, PATHINFO_FILENAME);
                    $cleanedFilename = $this->cleanTitle($filename);

                    if ($cleanedFilename === '') {
                        continue;
                    }

                    // Scenario 1: Filename contains both artist and title (e.g. "Pharrell Williams - Happy.lrc")
                    if ($searchArtist !== '' && str_contains($cleanedFilename, $searchArtist) && str_contains($cleanedFilename, $searchTitle)) {
                        $content = Storage::disk('local')->get($file);
                        if ($content !== null) {
                            return $content;
                        }
                        self::flushLocalIndex();
                    }

                    // Scenario 2: Filename is just the title (e.g. "Happy.lrc")
                    if ($cleanedFilename === $searchTitle) {
                        $content = Storage::disk('local')->get($file);
                        if ($content !== null) {
                            return $content;
                        }
                        self::flushLocalIndex();
                    }
                }
            }
        } catch (\Throwable) {
            // fail-silent
        }

        return null;
    }

    protected function fetchFromProductionMirror(string $prodUrl, string $stationSlug, string $title, string $artist): ?string
    {
        $cacheKey = 'xlocal_lyrics_mirror:'.md5("{$prodUrl}|{$stationSlug}|{$artist}|{$title}");
        $cached = Cache::get($cacheKey);
        if ($cached !== null) {
            return $cached !== '' ? $cached : null;
        }

        try {
            $baseUrl = rtrim($prodUrl, '/');
            $response = Http::connectTimeout(1)->timeout(2)->get("{$baseUrl}/radio/{$stationSlug}/lyrics", [
                'title' => $title,
                'artist' => $artist,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                if (is_array($data) && ! empty($data['lyrics']) && is_string($data['lyrics'])) {
                    $lyrics = $data['lyrics'];
                    $safeFilename = preg_replace('/[\x00-\x1F\x7F\/\\\\]/u', '', "{$artist} - {$title}.lrc");

                    // Never overwrite a locally uploaded .lrc (which may be synced) with a
                    // plain text mirror — the user's curated file is authoritative.
                    if (! Storage::disk('local')->exists("lyrics/lrc/{$safeFilename}")) {
                        Storage::disk('local')->put("lyrics/lrc/{$safeFilename}", $lyrics);
                    }

                    Cache::put($cacheKey, $lyrics, 86400);

                    return $lyrics;
                }
            }
        } catch (\Throwable) {
            // fail-silent on network errors
        }

        Cache::put($cacheKey, '', 3600);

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
        // Preserve Unicode letters and numbers so non-ASCII titles/artists match accurately
        $value = preg_replace('/[^\p{L}\p{N}]/u', '', $value) ?? $value;

        return $value;
    }
}
