<?php

namespace Modules\Radio\Services;

use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Modules\Radio\DTO\MetadataInfo;
use Modules\Radio\Events\ListenersUpdated;
use Modules\Radio\Events\TrackChanged;
use Modules\Radio\Models\RadioLyricsCache;
use Modules\Radio\Models\RadioMetadataCache;
use Modules\Radio\Models\RadioSongHistory;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Models\RadioStationAnalytics;
use Modules\Radio\Services\Artwork\ArtworkResolverManager;
use Modules\Radio\Services\Lyrics\LyricsProviderManager;

class MetadataService
{
    public function __construct(
        protected ProviderManager $providerManager,
        protected ArtworkResolverManager $artworkResolverManager,
        protected LyricsProviderManager $lyricsProviderManager
    ) {}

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
        if (! $metadata || empty($metadata->title) || $metadata->title === 'Unknown' || $metadata->title === 'Offline') {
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

            // 1. Resolve cover art if supports_artwork is enabled and provider didn't return an artwork URL
            if ($station->supports_artwork && empty($artworkUrl) && $title !== 'Offline' && $title !== 'Unknown') {
                $artworkSource = $station->settings_json['artwork_source'] ?? 'itunes';
                try {
                    $artworkUrl = $this->artworkResolverManager->driver($artworkSource)->resolve($title, $artist);
                } catch (\Throwable $e) {
                    // fail-silent
                }
            }

            // 2. Resolve lyrics if enabled
            if (($station->settings_json['lyrics_enabled'] ?? false) && $title !== 'Offline' && $title !== 'Unknown') {
                $lyricsCache = RadioLyricsCache::where('artist', $artist)->where('title', $title)->first();
                if (! $lyricsCache) {
                    $lyricsProvider = $station->settings_json['lyrics_provider'] ?? 'chartlyrics';
                    $lyricsApiKey = $station->settings_json['lyrics_api_key'] ?? null;
                    $lyrics = null;
                    try {
                        $lyrics = $this->lyricsProviderManager->driver($lyricsProvider)->fetch($title, $artist, $lyricsApiKey);
                    } catch (\Throwable $e) {
                        // fail-silent
                    }
                    if ($lyrics !== null) {
                        RadioLyricsCache::create([
                            'artist' => $artist,
                            'title' => $title,
                            'lyrics' => $lyrics,
                        ]);
                    }
                }
            }

            // Update cache
            $cache->title = $title;
            $cache->artist = $artist;
            $cache->listeners = $listeners;
            $cache->artwork_url = $artworkUrl; // null clears stale artwork when provider stops sending it
            if (! empty($metadata->historyJson)) {
                $cache->history_json = $metadata->historyJson;
            }
            $cache->save();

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
                    'played_at' => $metadata->playedAt,
                    'duration' => $metadata->duration,
                ],
                config('radio.cache_ttl', 5)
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

                // Dispatch TrackChanged event
                event(new TrackChanged($station, [
                    'title' => $title,
                    'artist' => $artist,
                    'album' => $metadata->album,
                    'listeners_count' => $listeners,
                    'artwork_url' => $artworkUrl,
                    'played_at' => now()->toIso8601String(),
                ]));
            }

            // Dispatch ListenersUpdated event
            if ($listenersChanged) {
                event(new ListenersUpdated($station, $listeners));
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
                'header' => 'Icy-MetaData: 1',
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
        @fread($stream, min($metaint, 65536));

        // Read the metadata block length (1 byte)
        $metaLengthByte = @fread($stream, 1);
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
        $metadataString = @fread($stream, $metaLength);
        fclose($stream);

        // Parse StreamTitle='Artist - Title';
        if (preg_match('/StreamTitle=\'(.*?)\';/i', $metadataString, $matches)) {
            $titleAndArtist = $matches[1];
            $parts = explode(' - ', $titleAndArtist, 2);
            $artist = trim($parts[0] ?? 'Unknown');
            $title = trim($parts[1] ?? 'Unknown');

            return new MetadataInfo($title, $artist, 0, null, []);
        }

        return null;
    }
}
