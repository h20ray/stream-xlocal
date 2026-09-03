<?php

declare(strict_types=1);

namespace Modules\Radio\Services\Lyrics;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Modules\Radio\Models\RadioLyricsCache;
use Modules\Radio\Models\RadioStation;

class LyricsService
{
    private const LYRICS_STORAGE_PATH = 'lyrics';

    public function __construct(
        protected LyricsProviderManager $providerManager,
        protected XLocalProvider $xlocalProvider
    ) {}

    /**
     * Get lyrics for a station and track (checking cache first, then fetching if missing).
     */
    public function getLyrics(RadioStation $station, string $title, string $artist): ?string
    {
        return $this->getLyricsWithSource($station, $title, $artist)['lyrics'];
    }

    /**
     * Like getLyrics, but also reports which source produced the result
     * (e.g. 'xlocal-lrc', 'database', 'musixmatch', 'xlocal-mirror').
     *
     * @return array{lyrics: ?string, source: ?string}
     */
    public function getLyricsWithSource(RadioStation $station, string $title, string $artist, bool $force = false): array
    {
        $title = trim($title);
        $artist = trim($artist);

        if ($title === '' || $artist === '') {
            return ['lyrics' => null, 'source' => null];
        }

        $provider = $station->settings_json['lyrics_provider'] ?? 'auto';
        if (empty($provider)) {
            $provider = 'auto';
        }

        $titleNorm = $this->normalize($title);
        $artistNorm = $this->normalize($artist);

        if ($provider === 'auto') {
            $chain = ['xlocal', 'musixmatch', 'chartlyrics', 'genius'];

            // 1. Try the synced .lrc library first — it is the authoritative,
            //    user-curated source and may carry timestamps the caches lack.
            $lyrics = $this->resolveFromLocalLrc($title, $artist);
            if ($lyrics !== null) {
                return $lyrics;
            }

            // 2. Try file storage JSON cache across all chain providers
            foreach ($chain as $p) {
                $filePath = $this->getLyricsFilePath($p, $titleNorm, $artistNorm);
                $lyrics = $this->tryFromFileStorage($p, $title, $artist, $titleNorm, $artistNorm, $filePath);
                if ($lyrics !== null) {
                    return ['lyrics' => $lyrics, 'source' => 'file-cache:'.$p];
                }
            }

            // 3. Try database cache (using 'auto' directory file path for cache sync)
            $filePath = $this->getLyricsFilePath('auto', $titleNorm, $artistNorm);
            $lyrics = $this->tryFromDatabase('auto', $title, $artist, $titleNorm, $artistNorm, $filePath);
            if ($lyrics !== null) {
                return ['lyrics' => $lyrics, 'source' => 'database'];
            }

            // 4. Fetch from provider upstream in sequence (smart fallback), skipping providers with a negative cache entry
            foreach ($chain as $p) {
                $pNegativeCacheKey = $this->negativeCacheKey($p, $titleNorm, $artistNorm);
                if ($force) {
                    Cache::forget($pNegativeCacheKey);
                } elseif (Cache::has($pNegativeCacheKey)) {
                    continue;
                }

                $apiKey = null;
                if ($p === 'genius') {
                    $apiKey = Setting::get('genius_api_token', '');
                    if (empty($apiKey)) {
                        continue;
                    }
                }

                $filePath = $this->getLyricsFilePath($p, $titleNorm, $artistNorm);
                $lyrics = $this->fetchFromUpstream($p, $title, $artist, $titleNorm, $artistNorm, $filePath, $apiKey, $station->slug);
                if ($lyrics !== null) {
                    $source = $p === 'xlocal' ? 'xlocal-mirror' : $p;

                    return ['lyrics' => $lyrics, 'source' => $source];
                }

                Cache::put($pNegativeCacheKey, true, 3600);
            }

            return ['lyrics' => null, 'source' => null];
        }

        // Single specific provider logic
        $apiKey = $station->settings_json['lyrics_api_key'] ?? null;
        if ($provider === 'genius' && empty($apiKey)) {
            $apiKey = Setting::get('genius_api_token', '');
        }

        $filePath = $this->getLyricsFilePath($provider, $titleNorm, $artistNorm);

        // 1. For xlocal, prefer the synced .lrc library over cached files or plain database text.
        if ($provider === 'xlocal') {
            $lyrics = $this->resolveFromLocalLrc($title, $artist);
            if ($lyrics !== null) {
                return $lyrics;
            }
        }

        // 2. Try file storage next
        $lyrics = $this->tryFromFileStorage($provider, $title, $artist, $titleNorm, $artistNorm, $filePath);
        if ($lyrics !== null) {
            return ['lyrics' => $lyrics, 'source' => 'file-cache:'.$provider];
        }

        // 3. Try database cache
        $lyrics = $this->tryFromDatabase($provider, $title, $artist, $titleNorm, $artistNorm, $filePath);
        if ($lyrics !== null) {
            return ['lyrics' => $lyrics, 'source' => 'database'];
        }

        // 4. Skip external upstream fetch if negative cached
        $pNegativeCacheKey = $this->negativeCacheKey($provider, $titleNorm, $artistNorm);
        if ($force) {
            Cache::forget($pNegativeCacheKey);
        } elseif (Cache::has($pNegativeCacheKey)) {
            return ['lyrics' => null, 'source' => 'negative-cache'];
        }

        // 5. Fetch from provider
        $lyrics = $this->fetchFromUpstream($provider, $title, $artist, $titleNorm, $artistNorm, $filePath, $apiKey, $station->slug);
        if ($lyrics === null) {
            // Short TTL so a transient provider outage is retried soon instead
            // of withholding lyrics for a full day.
            Cache::put($this->negativeCacheKey($provider, $titleNorm, $artistNorm), true, 3600);

            return ['lyrics' => null, 'source' => 'upstream-miss'];
        }

        $source = $provider === 'xlocal' ? 'xlocal-mirror' : $provider;

        return ['lyrics' => $lyrics, 'source' => $source];
    }

    /**
     * Resolve lyrics from the synced .lrc library, reconciling a stale plain
     * DB row so the metadata endpoint also serves the timestamped content.
     *
     * @return array{lyrics: string, source: 'xlocal-lrc'}|null
     */
    protected function resolveFromLocalLrc(string $title, string $artist): ?array
    {
        $lyrics = $this->xlocalProvider->findLocalLyrics($title, $artist);
        if ($lyrics === null) {
            return null;
        }

        // Reconcile a stale plain DB row (written by an earlier upstream fetch)
        // with the synced .lrc so the metadata endpoint serves the timestamps too.
        $this->ensureDatabaseEntry($title, $artist, $lyrics);

        return ['lyrics' => $lyrics, 'source' => 'xlocal-lrc'];
    }

    protected function tryFromFileStorage(
        string $provider,
        string $title,
        string $artist,
        string $titleNorm,
        string $artistNorm,
        string $filePath
    ): ?string {
        if (! Storage::disk('local')->exists($filePath)) {
            return null;
        }

        try {
            $payload = json_decode(Storage::disk('local')->get($filePath), true);
            if (is_array($payload) && ! empty($payload['lyrics'])) {
                $this->ensureDatabaseEntry($title, $artist, $payload['lyrics']);

                return $payload['lyrics'];
            }
        } catch (\Throwable $e) {
            Log::warning('[LyricsService] Failed to read lyrics file', [
                'file_path' => $filePath,
                'error' => $e->getMessage(),
            ]);
        }

        return null;
    }

    protected function tryFromDatabase(
        string $provider,
        string $title,
        string $artist,
        string $titleNorm,
        string $artistNorm,
        string $filePath
    ): ?string {
        // Case-insensitive lookup: the DB row is written with the sanitized title/artist
        // (metadata pipeline), while the player request may carry raw casing.
        $cached = RadioLyricsCache::whereRaw('LOWER(artist) = ?', [mb_strtolower($artist)])
            ->whereRaw('LOWER(title) = ?', [mb_strtolower($title)])
            ->first();
        if (! $cached || ! $cached->lyrics) {
            return null;
        }

        // Save to file storage if missing
        if (! Storage::disk('local')->exists($filePath)) {
            try {
                $this->saveLyricsToFile($filePath, $cached->lyrics);
            } catch (\Throwable $e) {
                Log::warning('[LyricsService] Failed to save lyrics to file from database cache', [
                    'file_path' => $filePath,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $cached->lyrics;
    }

    protected function fetchFromUpstream(
        string $provider,
        string $title,
        string $artist,
        string $titleNorm,
        string $artistNorm,
        string $filePath,
        ?string $apiKey,
        ?string $stationSlug = null
    ): ?string {
        try {
            $lyrics = $this->providerManager->driver($provider)->fetch($title, $artist, $apiKey, $stationSlug);
            if (! is_string($lyrics) || trim($lyrics) === '') {
                return null;
            }

            // Save to file
            try {
                $this->saveLyricsToFile($filePath, $lyrics);
            } catch (\Throwable $e) {
                Log::warning('[LyricsService] Failed to save upstream lyrics to file', [
                    'file_path' => $filePath,
                    'error' => $e->getMessage(),
                ]);
            }

            // Save to DB
            $this->ensureDatabaseEntry($title, $artist, $lyrics);

            return $lyrics;
        } catch (\Throwable $e) {
            Log::warning('[LyricsService] Upstream fetch failed', [
                'provider' => $provider,
                'title' => $title,
                'artist' => $artist,
                'error' => $e->getMessage(),
            ]);
        }

        return null;
    }

    protected function ensureDatabaseEntry(string $title, string $artist, string $lyrics): void
    {
        // Native SQL upsert (INSERT ... ON DUPLICATE KEY UPDATE) is 100% atomic in MySQL/MariaDB/SQLite.
        // Eloquent updateOrCreate is NOT atomic and races when concurrent requests (e.g. metadata poll
        // and player lyrics fetch) miss the initial SELECT simultaneously, causing a MySQL 1062 Duplicate
        // entry exception that dumps the entire raw LRC payload into laravel.log.
        try {
            RadioLyricsCache::upsert(
                [
                    [
                        'artist' => $artist,
                        'title' => $title,
                        'lyrics' => $lyrics,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ],
                ],
                ['artist', 'title'],
                ['lyrics', 'updated_at']
            );
        } catch (\Throwable $e) {
            Log::warning('[LyricsService] Native upsert failed, falling back to updateOrCreate', [
                'artist' => $artist,
                'title' => $title,
                'error' => $e->getMessage(),
            ]);

            try {
                RadioLyricsCache::updateOrCreate(
                    [
                        'artist' => $artist,
                        'title' => $title,
                    ],
                    [
                        'lyrics' => $lyrics,
                    ]
                );
            } catch (\Throwable $e) {
                // Swallow the residual race-condition duplicate key, but surface
                // anything else (e.g. a locked/missing table) to the logs.
                if (str_contains($e->getMessage(), 'Duplicate entry')) {
                    return;
                }

                Log::error('[LyricsService] Failed to persist lyrics cache entry', [
                    'artist' => $artist,
                    'title' => $title,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    protected function negativeCacheKey(string $provider, string $titleNorm, string $artistNorm): string
    {
        return 'lyrics_not_found:'.md5("{$provider}|{$titleNorm}|{$artistNorm}");
    }

    protected function getLyricsFilePath(string $provider, string $titleNorm, string $artistNorm): string
    {
        $hash = md5("{$provider}|{$titleNorm}|{$artistNorm}");
        $safeTitle = substr(preg_replace('/[^a-z0-9]/', '_', $titleNorm) ?? '', 0, 50);
        $safeArtist = substr(preg_replace('/[^a-z0-9]/', '_', $artistNorm) ?? '', 0, 50);

        return self::LYRICS_STORAGE_PATH.'/'.$provider.'/'.$hash.'_'.$safeTitle.'_'.$safeArtist.'.json';
    }

    protected function saveLyricsToFile(string $filePath, string $lyrics): void
    {
        $directory = dirname($filePath);

        if (! Storage::disk('local')->exists($directory)) {
            Storage::disk('local')->makeDirectory($directory, 0755, true);
        }

        $payload = [
            'lyrics' => $lyrics,
            'cached_at' => now()->toIso8601String(),
        ];

        Storage::disk('local')->put($filePath, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    protected function normalize(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $value = preg_replace('/\s+/', ' ', $value) ?? $value;

        return $value;
    }
}
