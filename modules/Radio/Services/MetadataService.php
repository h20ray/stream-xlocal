<?php

namespace Modules\Radio\Services;

use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Radio\DTO\MetadataInfo;
use Modules\Radio\Events\ListenersUpdated;
use Modules\Radio\Events\TrackChanged;
use Modules\Radio\Models\RadioMetadataCache;
use Modules\Radio\Models\RadioSongHistory;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Models\RadioStationAnalytics;
use Modules\Radio\Services\Artwork\ArtworkResolverManager;
use Modules\Radio\Services\Lyrics\LyricsService;

class MetadataService
{
    public function __construct(
        protected ProviderManager $providerManager,
        protected ArtworkResolverManager $artworkResolverManager,
        protected LyricsService $lyricsService
    ) {}

    public function syncIfStale(RadioStation $station, int $seconds = 3): ?RadioMetadataCache
    {
        $cache = $station->relationLoaded('metadataCache') ? $station->metadataCache : $station->metadataCache()->first();
        $lastSync = $cache?->updated_at;
        $isStale = ! $cache || ! $lastSync || $lastSync->diffInSeconds(now()) > $seconds;

        if (! $isStale) {
            return $cache;
        }

        $lock = Cache::lock("radio:sync-lock:{$station->id}", 3);

        if (! $lock->get()) {
            return $cache;
        }

        try {
            $newCache = $this->sync($station);
            if ($newCache) {
                $station->setRelation('metadataCache', $newCache);

                return $newCache;
            }

            return $cache;
        } finally {
            $lock->release();
        }
    }

    public function sync(RadioStation $station): ?RadioMetadataCache
    {
        $metadata = null;

        try {
            $driver = $this->providerManager->driver($station->provider);
            $metadata = $driver->fetchMetadata(
                $station->api_base_url ?? '',
                $station->station_identifier ?? ''
            );
        } catch (Exception $e) {
            logger()->warning('Radio metadata fetch failed for station '.$station->id.': '.$e->getMessage());
        }

        // If the provider fails or returns unknown values, trigger our robust stream headers fallback
        $isGeneric = ! $metadata
            || empty($metadata->title)
            || in_array($metadata->title, ['Unknown', 'Offline', 'Station Stream'], true);

        if ($isGeneric) {
            $fallback = $this->extractFallbackMetadata($station);
            if ($fallback) {
                // Preserve listeners from previous cache if fallback doesn't provide them
                if ($metadata && $metadata->listeners > 0) {
                    $fallback->listeners = $metadata->listeners;
                }
                $metadata = $fallback;
            }
        }

        if (! $metadata) {
            return null;
        }

        return $this->processMetadataUpdate($station, $metadata);
    }

    public function processMetadataUpdate(RadioStation $station, MetadataInfo $metadata): RadioMetadataCache
    {
        return DB::transaction(function () use ($station, $metadata) {
            // Get or create metadata cache
            $cache = RadioMetadataCache::firstOrNew(['station_id' => $station->id]);

            $title = $metadata->title ?? 'Offline';
            $artist = $metadata->artist ?? 'Offline';
            $listeners = $metadata->listeners;
            $artworkUrl = $metadata->artworkUrl;

            $trackChanged = ($cache->title !== $title || $cache->artist !== $artist);
            $listenersChanged = ($cache->listeners !== $listeners);

            // 1. Resolve cover art if supports_artwork is enabled
            if ($station->supports_artwork && $title !== 'Offline' && $title !== 'Unknown') {
                $artworkSource = $station->settings_json['artwork_source'] ?? 'auto';

                if ($artworkSource === 'auto') {
                    // Priority 1: Provider stream artwork ($artworkUrl already populated if present)
                    // Priority 2: External artwork resolver (iTunes)
                    if (empty($artworkUrl)) {
                        try {
                            $artworkUrl = $this->artworkResolverManager->driver('itunes')->resolve($title, $artist);
                        } catch (\Throwable $e) {
                            // fail-silent
                        }
                    }
                } elseif (empty($artworkUrl) && $artworkSource !== 'none') {
                    try {
                        $artworkUrl = $this->artworkResolverManager->driver($artworkSource)->resolve($title, $artist);
                    } catch (\Throwable $e) {
                        // fail-silent
                    }
                }

                // Priority 3: Fallback default artwork URL if set
                if (empty($artworkUrl) && ! empty($station->settings_json['default_artwork_url'])) {
                    $artworkUrl = $station->settings_json['default_artwork_url'];
                }
            }

            // 2. Resolve lyrics if enabled
            if (($station->settings_json['lyrics_enabled'] ?? false) && $title !== 'Offline' && $title !== 'Unknown') {
                $this->lyricsService->getLyrics($station, $title, $artist);
            }

            // Update cache
            $cache->title = $title;
            $cache->artist = $artist;
            $cache->listeners = $listeners;
            $cache->artwork_url = $artworkUrl; // null clears stale artwork when provider stops sending it
            if ($metadata->playedAt !== null) {
                $cache->played_at = $metadata->playedAt;
            }
            if ($metadata->duration !== null) {
                $cache->duration = $metadata->duration;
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

            // Put in fast cache for SSE stream
            Cache::put(
                "radio:{$station->id}:metadata",
                [
                    'song' => $title,
                    'artist' => $artist,
                    'listeners' => $listeners,
                    'artwork_url' => $artworkUrl ?? $cache->artwork_url,
                    'health' => $station->health_status,
                    'updated_at' => $cache->updated_at?->toIso8601String() ?? now()->toIso8601String(),
                    'played_at' => $cache->played_at,
                    'duration' => $cache->duration,
                ],
                config('radio.cache_ttl', 3)
            );

            // Write song history if track changed
            if ($trackChanged && $title !== 'Offline' && $title !== 'Unknown') {
                RadioSongHistory::create([
                    'station_id' => $station->id,
                    'title' => $title,
                    'artist' => $artist,
                    'album' => $metadata->album,
                    'listeners_count' => $listeners,
                    'artwork_url' => $artworkUrl,
                    'played_at' => now(),
                ]);

                // Dispatch TrackChanged event (safely catch broadcast errors)
                try {
                    event(new TrackChanged($station, [
                        'title' => $title,
                        'artist' => $artist,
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

            return $cache;
        });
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
        $opts = [
            'http' => [
                'method' => 'GET',
                'header' => "Icy-MetaData: 1\r\nUser-Agent: VLC/3.0.18",
                'timeout' => 3,
            ],
        ];

        $context = stream_context_create($opts);
        $stream = @fopen($streamUrl, 'r', false, $context);

        if (! $stream) {
            return null;
        }

        $headers = stream_get_meta_data($stream);
        $wrapperData = $headers['wrapper_data'] ?? [];

        $metaint = null;
        foreach ($wrapperData as $header) {
            if (stripos($header, 'icy-metaint:') === 0) {
                $parts = explode(':', $header);
                $metaint = isset($parts[1]) ? (int) trim($parts[1]) : null;
                break;
            }
        }

        if (! $metaint || $metaint > 65536) {
            fclose($stream);

            return null;
        }

        // Read stream data up to the metaint block (capped for safety)
        $this->readExact($stream, min($metaint, 65536));

        // Read the metadata block length (1 byte)
        $metaLengthByte = $this->readExact($stream, 1);
        if (empty($metaLengthByte)) {
            fclose($stream);

            return null;
        }

        $metaLength = ord($metaLengthByte) * 16;
        if ($metaLength <= 0) {
            fclose($stream);

            return null;
        }

        // Read the actual metadata string
        $metadataString = $this->readExact($stream, $metaLength);
        fclose($stream);

        // Parse StreamTitle='Artist - Title';
        if (preg_match('/StreamTitle=\'(.*?)\';/i', $metadataString, $matches)) {
            $titleAndArtist = $matches[1];
            $parts = explode(' - ', $titleAndArtist, 2);

            if (count($parts) === 2) {
                $artist = trim($parts[0]);
                $title = trim($parts[1]);
            } else {
                $artist = 'Unknown';
                $title = trim($parts[0]);
            }

            $duration = null;
            if (preg_match('/duration=([\d%A-F:]+)/i', $metadataString, $durMatches)) {
                $rawDur = urldecode($durMatches[1]);
                if (str_contains($rawDur, ':')) {
                    $durParts = explode(':', $rawDur);
                    $duration = ((int) ($durParts[0] ?? 0) * 60) + (int) ($durParts[1] ?? 0);
                } elseif (is_numeric($rawDur)) {
                    $duration = (int) $rawDur;
                }
            }

            return new MetadataInfo(
                title: $title,
                artist: $artist,
                listeners: 0,
                artworkUrl: null,
                historyJson: [],
                playedAt: time(),
                duration: $duration
            );
        }

        return null;
    }

    /**
     * Read exact byte length from stream across TCP chunk boundaries.
     */
    protected function readExact($stream, int $length): string
    {
        $data = '';
        while (strlen($data) < $length && ! feof($stream)) {
            $chunk = @fread($stream, $length - strlen($data));
            if ($chunk === false || $chunk === '') {
                break;
            }
            $data .= $chunk;
        }

        return $data;
    }
}
