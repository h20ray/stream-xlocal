<?php

namespace Modules\Radio\Services;

use App\Models\Setting;
use Exception;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Testing\Fakes\QueueFake;
use Modules\Radio\DTO\MetadataInfo;
use Modules\Radio\Events\ListenersUpdated;
use Modules\Radio\Events\TrackChanged;
use Modules\Radio\Models\RadioHarvesterLog;
use Modules\Radio\Models\RadioMetadataCache;
use Modules\Radio\Models\RadioSongHistory;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Models\RadioStationAnalytics;
use Modules\Radio\Services\Analytics\MetadataPipeline;
use Modules\Radio\Services\Artwork\ArtworkResolverManager;
use Modules\Radio\Services\Artwork\ArtworkStorageService;
use Modules\Radio\Services\Lyrics\LyricsService;

class MetadataService
{
    public function __construct(
        protected ProviderManager $providerManager,
        protected ArtworkResolverManager $artworkResolverManager,
        protected LyricsService $lyricsService,
        protected IcyMetadataExtractor $icyMetadataExtractor,
        protected MetadataPipeline $metadataPipeline,
        protected ArtworkStorageService $artworkStorage,
        protected UrlSafetyGuard $urlSafety,
    ) {}

    public function syncIfStale(RadioStation $station, int $seconds = 3): ?RadioMetadataCache
    {
        $cache = $station->relationLoaded('metadataCache') ? $station->metadataCache : $station->metadataCache()->first();
        $lastSync = $cache?->updated_at;
        $isStale = ! $cache || ! $lastSync || $lastSync->diffInSeconds(now()) > $seconds;

        if (! $isStale) {
            return $cache;
        }

        $lock = Cache::lock("radio:sync-lock:{$station->id}", 30);

        if (! $lock->get()) {
            return $cache;
        }

        $result = $cache;

        try {
            $newCache = $this->sync($station);

            if ($newCache) {
                $station->setRelation('metadataCache', $newCache);
                $result = $newCache;
            }
        } finally {
            $lock->release();
        }

        // Opportunistically trigger the Harvester when active traffic occurs and
        // a harvest is due. Runs AFTER the per-station sync lock is released so
        // a long harvest cannot pin the station's sync lock; the global cache
        // throttle below limits this to once per minute regardless of how many
        // stations are being polled.
        $this->triggerOpportunisticHarvest();

        return $result;
    }

    /**
     * Auto-triggers harvester probe when active web traffic occurs,
     * keeping harvester analytics active even without a system cron job.
     *
     * Throttled globally to one invocation per 60 seconds, and only when a
     * harvest is genuinely due (last actual dispatch older than the interval),
     * so per-request polling of many stations cannot fan out into a swarm of
     * synchronous harvest runs.
     */
    protected function triggerOpportunisticHarvest(): void
    {
        try {
            // Never run a full harvester sweep inline inside a public HTTP request
            // when the queue driver is synchronous (e.g. Plesk without a queue worker).
            // Allow Queue::fake() in tests to still exercise the async dispatch path.
            if (config('queue.default') === 'sync' && ! (app('queue') instanceof QueueFake)) {
                return;
            }

            $enabled = Setting::get('auto_probe_plugin_enabled', 'true') === 'true';
            if (! $enabled) {
                return;
            }

            $scopeIds = json_decode((string) Setting::get('auto_probe_scope_ids', '[]'), true) ?: [];
            if ($scopeIds === []) {
                return;
            }

            $lock = Cache::lock('radio:opportunistic-harvester-lock', 10);
            if (! $lock->get()) {
                return;
            }

            try {
                // Global throttle: at most one opportunistic harvest per minute.
                if (Cache::has('radio:opportunistic-harvest-throttle')) {
                    return;
                }

                // Gate on the last actual dispatch, not the scheduler heartbeat.
                $lastRunStr = Setting::get('auto_harvester_last_dispatch_at');
                if ($lastRunStr) {
                    $lastRun = Carbon::parse($lastRunStr);
                    if ($lastRun->diffInSeconds(now()) < 115) {
                        return;
                    }
                }

                Cache::put('radio:opportunistic-harvest-throttle', true, 60);

                Artisan::call('radio:harvest-metadata');
            } finally {
                $lock->release();
            }
        } catch (\Throwable) {
            // fail-silent
        }
    }

    public function sync(RadioStation $station): ?RadioMetadataCache
    {
        $startTime = microtime(true);
        $sourceMode = $station->settings_json['metadata_source'] ?? 'auto';

        // 1. Custom Static Branding Mode
        if ($sourceMode === 'custom') {
            $customTitle = $station->settings_json['custom_title'] ?? $station->name;
            $customArtist = $station->settings_json['custom_artist'] ?? '';
            $metadata = new MetadataInfo(
                title: $customTitle ?: $station->name,
                artist: $customArtist,
                listeners: 0
            );

            return $this->processMetadataUpdate($station, $metadata, (int) ((microtime(true) - $startTime) * 1000));
        }

        $metadata = null;

        // 2. Query Server API unless stream_url mode is selected
        if ($sourceMode !== 'stream_url' && $sourceMode !== 'stream_only') {
            try {
                $driver = $this->providerManager->driver($station->provider);
                $metadata = $driver->fetchMetadata(
                    $station->api_base_url ?? '',
                    $station->station_identifier ?? ''
                );
            } catch (Exception $e) {
                logger()->warning('Radio metadata fetch failed for station '.$station->id.': '.$e->getMessage());
            }
        }

        // 3. Fallback to ICY Stream Headers if mode is 'auto' or 'stream_url'
        $isGeneric = ! $metadata
            || empty($metadata->title)
            || in_array($metadata->title, ['Unknown', 'Offline', 'Station Stream'], true);

        if ($sourceMode === 'stream_url' || $sourceMode === 'stream_only' || ($sourceMode === 'auto' && $isGeneric)) {
            $fallback = $this->extractFallbackMetadata($station);
            if ($fallback) {
                // Preserve listeners from previous cache/API if fallback doesn't provide them
                if ($metadata && $metadata->listeners > 0) {
                    $fallback->listeners = $metadata->listeners;
                }
                $metadata = $fallback;
            }
        }

        $responseMs = (int) ((microtime(true) - $startTime) * 1000);

        if (! $metadata) {
            try {
                RadioHarvesterLog::create([
                    'station_id' => $station->id,
                    'status' => 'failed',
                    'message' => 'Metadata probe returned empty or unparseable response',
                    'response_ms' => $responseMs,
                ]);
            } catch (\Throwable $e) {
                // fail-silent for log writing error
            }

            return null;
        }

        // 4. Decoupled Listener Count Resolution
        $listenerSource = $station->settings_json['listener_source'] ?? 'api_base_url';
        if ($station->supports_listeners && in_array($listenerSource, ['stream_url', 'custom'], true)) {
            $listenerUrl = ($listenerSource === 'custom')
                ? ($station->settings_json['listener_stats_url'] ?? '')
                : $station->stream_url;

            if (! empty($listenerUrl)) {
                try {
                    // Try direct generic JSON endpoint extraction first for custom URLs
                    if ($listenerSource === 'custom') {
                        try {
                            $res = Http::connectTimeout(2)->timeout(3)->get($listenerUrl);
                            if ($res->successful()) {
                                $data = $res->json();
                                $count = $data['listeners'] ?? $data['listeners_count'] ?? $data['current_listeners'] ?? $data['total_listeners'] ?? null;
                                if (is_numeric($count) && (int) $count >= 0) {
                                    $metadata->listeners = (int) $count;
                                }
                            }
                        } catch (Exception $e) {
                            // continue to driver fallbacks
                        }
                    }

                    if ($metadata->listeners <= 0) {
                        $driversToTry = ['revma', 'azuracast', 'icecast', 'shoutcast'];
                        foreach ($driversToTry as $driverName) {
                            try {
                                $listenerDriver = $this->providerManager->driver($driverName);
                                $listenerMeta = $listenerDriver->fetchMetadata($listenerUrl, $station->station_identifier ?? '');
                                if ($listenerMeta && $listenerMeta->listeners > 0) {
                                    $metadata->listeners = max($metadata->listeners, $listenerMeta->listeners);
                                    break;
                                }
                            } catch (Exception $e) {
                                // continue trying next driver
                            }
                        }
                    }
                } catch (\Throwable $e) {
                    logger()->warning('Decoupled listener count fetch failed for station '.$station->id.': '.$e->getMessage());
                }
            }
        }

        return $this->processMetadataUpdate($station, $metadata, $responseMs);
    }

    /**
     * Persist a remote artwork URL locally (same-origin `/storage/...`) when it
     * is an external http(s) URL. Local paths, `data:` URIs, and download
     * failures return the URL unchanged so the artwork still renders.
     *
     * The client artwork proxy (POST /radio/artwork/proxy) is a fallback for
     * URLs that slip through; persisting here means the metadata endpoint,
     * SSE events, and song history all serve same-origin artwork and the
     * client never re-proxies the same external URL on every poll.
     */
    private function persistArtworkLocally(?string $artworkUrl): ?string
    {
        try {
            if ($artworkUrl === null || $artworkUrl === '') {
                return $artworkUrl;
            }

            // Already local (root-relative `/storage/...`, a full same-origin
            // URL whose path is under `/storage/`, or an inline data URI) —
            // nothing to fetch. Note: an absolute URL is only treated as local
            // when it points at THIS app's host; a foreign CDN URL that merely
            // contains the literal `/storage/` in its path must still be
            // persisted (and, on the client, proxied) rather than mangled into
            // a bogus root-relative path.
            if (str_starts_with($artworkUrl, '/storage/')
                || str_starts_with($artworkUrl, 'data:')) {
                return $artworkUrl;
            }

            if (str_starts_with($artworkUrl, 'http://') || str_starts_with($artworkUrl, 'https://')) {
                $isLocalHost = str_contains($artworkUrl, '/storage/')
                    && $this->urlIsAppOrigin($artworkUrl);

                if ($isLocalHost) {
                    return $artworkUrl;
                }
            }

            // SSRF guard: reject non-http(s) schemes and hosts resolving to
            // loopback/private/link-local/reserved addresses. Returns true in
            // local/testing env so tests using Http::fake are unaffected.
            if (! $this->urlSafety->isAllowed($artworkUrl)) {
                return $artworkUrl;
            }

            return $this->artworkStorage->store($artworkUrl) ?? $artworkUrl;
        } catch (\Throwable) {
            // Fail-silent — never break sync on artwork storage failure.
            return $artworkUrl;
        }
    }

    /**
     * Whether an absolute URL points at this application's own origin, so a
     * `/storage/` path in it is genuinely same-origin (not a foreign CDN path).
     */
    private function urlIsAppOrigin(string $url): bool
    {
        try {
            return parse_url($url, PHP_URL_HOST) === parse_url(url('/'), PHP_URL_HOST);
        } catch (\Throwable) {
            return false;
        }
    }

    public function processMetadataUpdate(RadioStation $station, MetadataInfo $metadata, ?int $responseMs = null): RadioMetadataCache
    {
        $title = $metadata->title ?? 'Offline';
        $artist = $metadata->artist ?? 'Offline';
        $listeners = $metadata->listeners;
        $artworkUrl = $metadata->artworkUrl;

        // 1. Run Metadata Analytics & Sanitization Pipeline first, OUTSIDE the
        //    DB transaction. Contested classifications can trigger an iTunes
        //    catalog lookup (pooled, up to ~3s on a cold cache); holding the
        //    transaction open across that would pin the connection and block
        //    concurrent station syncs. The 24h shared cache absorbs repeat hits.
        //    Play-count increments are deliberately deferred to the transaction
        //    below (gated on $trackChanged) rather than done inside the
        //    resolver — this sync runs every few seconds for the same song, and
        //    counting every tick would inflate play counts by orders of
        //    magnitude for a single continuous play.
        $pipelineResult = $this->metadataPipeline->process($title, $artist, $station->name, $artworkUrl, false);
        $cleanTitle = $pipelineResult->cleanTitle;
        $cleanArtist = $pipelineResult->cleanArtist;
        if ($pipelineResult->artworkUrl) {
            $artworkUrl = $pipelineResult->artworkUrl;
        }

        // 1b. Resolve cover art + persist external artwork OUTSIDE the DB
        // transaction. Artwork resolution can hit iTunes (pooled, up to ~3s on
        // a cold cache) and local persistence performs a network download (up
        // to 10s). Holding the transaction open across that would pin the
        // connection and block concurrent station syncs — the same reason the
        // metadata pipeline runs above the transaction. The resolved URL is
        // then shared into the transaction for the cache/SSE/history writes.
        $artworkSource = $station->settings_json['artwork_source'] ?? 'auto';
        if (($station->supports_artwork || $artworkSource !== 'none') && $cleanTitle !== 'Offline' && $cleanTitle !== 'Unknown') {
            $isGenericArt = empty($artworkUrl) || str_contains($artworkUrl, 'album_art.');

            if ($artworkSource === 'custom') {
                $artworkUrl = $station->cover_url ?? $this->resolveDefaultArtworkUrl($station);
            } elseif ($artworkSource === 'itunes') {
                try {
                    $resolvedArt = $this->artworkResolverManager->driver('itunes')->resolve($cleanTitle, $cleanArtist);
                    if (! empty($resolvedArt)) {
                        $artworkUrl = $resolvedArt;
                    }
                } catch (\Throwable $e) {
                    // fail-silent
                }
            } elseif ($artworkSource === 'auto') {
                // Priority 1: Provider stream artwork ($artworkUrl)
                // Priority 2: External artwork resolver (iTunes) if empty or generic default art
                if ($isGenericArt) {
                    try {
                        $resolvedArt = $this->artworkResolverManager->driver('itunes')->resolve($cleanTitle, $cleanArtist);
                        if (! empty($resolvedArt)) {
                            $artworkUrl = $resolvedArt;
                        }
                    } catch (\Throwable $e) {
                        // fail-silent
                    }
                }
            }

            // Priority 3: Fallback custom cover URL or default artwork URL if set
            if (empty($artworkUrl) || str_contains($artworkUrl, 'album_art.')) {
                $fallbackCover = $station->cover_url ?? $this->resolveDefaultArtworkUrl($station);
                if (! empty($fallbackCover)) {
                    $artworkUrl = $fallbackCover;
                }
            }
        }

        // Persist external artwork to local storage so the metadata
        // endpoint, SSE events, and song history all serve same-origin
        // URLs — the client then has nothing to re-proxy on every poll.
        $artworkUrl = $this->persistArtworkLocally($artworkUrl);

        // 1c. Resolve lyrics OUTSIDE the DB transaction so slow/failing
        // external lyrics providers never pin a DB connection or row locks.
        if (($station->settings_json['lyrics_enabled'] ?? false) && $cleanTitle !== 'Offline' && $cleanTitle !== 'Unknown') {
            try {
                $this->lyricsService->getLyrics($station, $cleanTitle, $cleanArtist);
            } catch (\Throwable) {
                // fail-silent
            }
        }

        return DB::transaction(function () use ($station, $metadata, $pipelineResult, $title, $listeners, $artworkUrl, $cleanTitle, $cleanArtist, $responseMs) {
            // Get or create metadata cache
            $cache = RadioMetadataCache::firstOrNew(['station_id' => $station->id]);

            $trackChanged = ($cache->title !== $cleanTitle || $cache->artist !== $cleanArtist);

            // Debounce / Anti-Spam protection: if a stream metadata is stuck or flapping
            // (e.g. dropping to offline/jingle and bouncing back to the same song within < 180s),
            // do not create duplicate history records or inflate track play counts.
            $isSpamOrFlapping = false;
            if ($trackChanged && $cleanTitle !== 'Offline' && $cleanTitle !== 'Unknown') {
                $isSpamOrFlapping = RadioSongHistory::where('station_id', $station->id)
                    ->where('title', $cleanTitle)
                    ->where('artist', $cleanArtist)
                    ->where('played_at', '>=', now()->subSeconds(180))
                    ->exists();
            }

            // Count a play only when the station actually switched to this song.
            // The resolver runs on every sync tick; without this gate a single
            // song playing for minutes would accrue dozens of phantom plays.
            if ($trackChanged && ! $isSpamOrFlapping && $pipelineResult->parentTrack !== null) {
                $pipelineResult->parentTrack->increment('play_count');
                if ($pipelineResult->trackVariant !== null) {
                    $pipelineResult->trackVariant->increment('play_count');
                }
            }
            $listenersChanged = ($cache->listeners !== $listeners);

            // Update cache with sanitized metadata
            $cache->title = $cleanTitle;
            $cache->artist = $cleanArtist;
            $cache->listeners = $listeners;
            $cache->artwork_url = $artworkUrl; // null clears stale artwork when provider stops sending it
            if ($trackChanged) {
                $cache->played_at = $metadata->playedAt ?? time();
                $cache->duration = $metadata->duration ?? 0;
            } else {
                if ($metadata->playedAt !== null) {
                    $cache->played_at = $metadata->playedAt;
                }
                if ($metadata->duration !== null) {
                    $cache->duration = $metadata->duration;
                }
            }
            if (! empty($metadata->historyJson)) {
                $cache->history_json = $metadata->historyJson;
            }
            $cache->save();

            // Touch station last_metadata_sync
            try {
                $station->forceFill(['last_metadata_sync' => now()])->saveQuietly();
            } catch (\Throwable $e) {
                // Ignore silent save error
            }

            // Put sanitized metadata in fast cache for SSE stream
            Cache::put(
                "radio:{$station->id}:metadata",
                [
                    'song' => $cleanTitle,
                    'artist' => $cleanArtist,
                    'listeners' => $listeners,
                    'artwork_url' => $artworkUrl ?? $cache->artwork_url,
                    'health' => $station->health_status,
                    'updated_at' => $cache->updated_at?->toIso8601String() ?? now()->toIso8601String(),
                    'played_at' => $cache->played_at,
                    'duration' => $cache->duration,
                ],
                config('radio.cache_ttl', 3)
            );

            // Write song history if track changed and not a flapping repeat
            if ($trackChanged && ! $isSpamOrFlapping && $cleanTitle !== 'Offline' && $cleanTitle !== 'Unknown') {
                RadioSongHistory::create([
                    'station_id' => $station->id,
                    'content_type' => $pipelineResult->contentType,
                    'track_id' => $pipelineResult->parentTrack?->id,
                    'track_variant_id' => $pipelineResult->trackVariant?->id,
                    'title' => $cleanTitle,
                    'artist' => $cleanArtist,
                    'album' => $metadata->album,
                    'genre' => $pipelineResult->genre,
                    'listeners_count' => $listeners,
                    'artwork_url' => $artworkUrl,
                    'played_at' => now(),
                ]);

                // Dispatch TrackChanged event (safely catch broadcast errors)
                try {
                    event(new TrackChanged($station, [
                        'title' => $cleanTitle,
                        'artist' => $cleanArtist,
                        'album' => $metadata->album,
                        'listeners_count' => $listeners,
                        'artwork_url' => $artworkUrl,
                        'played_at' => now()->toIso8601String(),
                    ]));
                } catch (\Throwable $e) {
                    Log::warning('Broadcast TrackChanged failed: '.$e->getMessage());
                }
            }

            // Dispatch ListenersUpdated event (safely catch broadcast errors)
            if ($listenersChanged) {
                try {
                    event(new ListenersUpdated($station, $listeners));
                } catch (\Throwable $e) {
                    Log::warning('Broadcast ListenersUpdated failed: '.$e->getMessage());
                }
            }

            // Record analytics trends if enabled
            if (config('radio.plugins.analytics', true) && $title !== 'Offline') {
                $lastRecord = RadioStationAnalytics::where('station_id', $station->id)
                    ->latest('recorded_at')
                    ->first();

                if (! $lastRecord || $lastRecord->recorded_at->diffInMinutes(now()) >= 5 || $lastRecord->listeners_count !== $listeners) {
                    RadioStationAnalytics::create([
                        'station_id' => $station->id,
                        'listeners_count' => $listeners,
                        'recorded_at' => now(),
                    ]);
                }
            }

            // Record harvester log entry for this probe execution. Success
            // entries are throttled to one per station per 5 minutes (and always
            // written on a track change) so high-frequency pollers (SSE/polling
            // metadata endpoints, API clients) cannot grow the table unbounded.
            $lastSuccessLog = RadioHarvesterLog::query()
                ->where('station_id', $station->id)
                ->where('status', 'success')
                ->latest('created_at')
                ->first();

            $logDue = $trackChanged
                || ! $lastSuccessLog
                || $lastSuccessLog->created_at->diffInMinutes(now()) >= 5;

            if ($logDue) {
                try {
                    RadioHarvesterLog::create([
                        'station_id' => $station->id,
                        'status' => 'success',
                        'message' => $trackChanged
                            ? "Track changed to {$cleanTitle} — {$cleanArtist}"
                            : "Synced {$cleanTitle} — {$cleanArtist}",
                        'title' => $cleanTitle,
                        'artist' => $cleanArtist,
                        'listeners' => $listeners,
                        'response_ms' => $responseMs,
                    ]);
                } catch (\Throwable $e) {
                    // fail-silent for log writing error
                }
            }

            return $cache;
        });
    }

    /**
     * Resolve the station's configured default artwork URL, resolving any saved
     * storage path to a usable URL via the station's storage resolver.
     */
    protected function resolveDefaultArtworkUrl(RadioStation $station): ?string
    {
        if (! isset($station->settings_json['default_artwork_url'])) {
            return null;
        }

        return $station->resolveStorageUrl((string) $station->settings_json['default_artwork_url']);
    }

    /**
     * Fallback metadata extraction from stream status or stream headers directly.
     */
    protected function extractFallbackMetadata(RadioStation $station): ?MetadataInfo
    {
        // Avoid blocking live audio stream fopen reads during synchronous page rendering
        if (request()->hasHeader('X-Inertia') || request()->routeIs('radio.show')) {
            return null;
        }

        try {
            return $this->extractFromIcyStream($station->stream_url);
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Pull metadata from direct SHOUTcast/Icecast stream headers (ICY protocol).
     */
    public function extractFromIcyStream(string $streamUrl): ?MetadataInfo
    {
        return $this->icyMetadataExtractor->extractFromIcyStream($streamUrl);
    }
}
