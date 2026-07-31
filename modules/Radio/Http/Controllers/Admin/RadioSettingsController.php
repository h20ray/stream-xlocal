<?php

namespace Modules\Radio\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Radio\Models\RadioSongHistory;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Models\RadioStationAnalytics;
use Modules\Radio\Models\RadioTrack;
use Modules\Radio\Services\Analytics\ContentClassifier;
use Modules\Radio\Services\Analytics\TrackSanitizer;

class RadioSettingsController extends Controller
{
    /**
     * Display Radio Settings.
     */
    public function settings(): Response
    {
        return Inertia::render('radio/Settings', [
            'settings' => [
                'radio_cache_ttl' => (int) Setting::get('radio_cache_ttl', config('radio.cache_ttl')),
                'radio_health_interval' => (int) Setting::get('radio_health_interval', config('radio.health_interval')),
                'radio_metadata_interval' => (int) Setting::get('radio_metadata_interval', config('radio.metadata_interval')),
                'radio_request_timeout' => (int) Setting::get('radio_request_timeout', config('radio.request_timeout')),
                'radio_retry_count' => (int) Setting::get('radio_retry_count', config('radio.retry_count')),
                'radio_stream_protection_enabled' => filter_var(Setting::get('radio_stream_protection_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
                'radio_stream_offloading_enabled' => filter_var(Setting::get('radio_stream_offloading_enabled', 'false'), FILTER_VALIDATE_BOOLEAN),
                'radio_seo_default_title' => Setting::get('radio_seo_default_title', 'Radio Platform'),
                'radio_seo_default_description' => Setting::get('radio_seo_default_description', 'Listen to live radio stations'),
                'radio_seo_default_og_image' => Setting::get('radio_seo_default_og_image', ''),
                'radio_seo_meta_keywords' => Setting::get('radio_seo_meta_keywords', 'radio, streaming, live'),
                'genius_api_token' => Setting::get('genius_api_token', ''),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        return $this->updateSettings($request);
    }

    /**
     * Update Settings.
     */
    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'radio_cache_ttl' => ['required', 'integer', 'min:1'],
            'radio_health_interval' => ['required', 'integer', 'min:5'],
            'radio_metadata_interval' => ['required', 'integer', 'min:1'],
            'radio_request_timeout' => ['required', 'integer', 'min:1'],
            'radio_retry_count' => ['required', 'integer', 'min:0'],
            'radio_stream_protection_enabled' => ['nullable', 'boolean'],
            'radio_stream_offloading_enabled' => ['nullable', 'boolean'],
            'radio_seo_default_title' => ['nullable', 'string', 'max:255'],
            'radio_seo_default_description' => ['nullable', 'string', 'max:500'],
            'radio_seo_default_og_image' => ['nullable', 'string', 'max:2048'],
            'radio_seo_meta_keywords' => ['nullable', 'string', 'max:500'],
            'genius_api_token' => ['nullable', 'string', 'max:255'],
        ]);

        foreach ($validated as $key => $value) {
            if (is_bool($value)) {
                Setting::set($key, $value ? 'true' : 'false');
            } else {
                Setting::set($key, $value ?? '');
            }
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Radio Settings updated successfully.')]);

        return redirect()->back();
    }

    public function analytics(Request $request): Response
    {
        $timeframe = $request->query('timeframe', '24h');
        $stationIdParam = $request->query('station_id');

        $startDate = match ($timeframe) {
            '7d' => now()->subDays(7),
            '30d' => now()->subDays(30),
            default => now()->subHours(24),
        };

        $numericStationId = (is_numeric($stationIdParam) && (int) $stationIdParam > 0) ? (int) $stationIdParam : null;

        // Auto-reclassify any legacy history records that were saved before classification
        $unclassifiedRows = RadioSongHistory::with('station')
            ->where(function ($q) {
                $q->whereNull('content_type')
                    ->orWhere('content_type', 'song');
            })
            ->where(function ($q) {
                $q->where('title', 'LIKE', '%SPOT%')
                    ->orWhere('title', 'LIKE', '%PROMO%')
                    ->orWhere('title', 'LIKE', '%SWEEPER%')
                    ->orWhere('title', 'LIKE', '%TAGLINE%')
                    ->orWhere('title', 'LIKE', '%PRAMBORS%')
                    ->orWhere('title', 'LIKE', '%DRY%')
                    ->orWhere('artist', 'LIKE', '%SPOT%')
                    ->orWhere('artist', 'LIKE', '%PROMO%')
                    ->orWhere('artist', 'LIKE', '%SWEEPER%')
                    ->orWhere('artist', 'LIKE', '%PRAMBORS%')
                    ->orWhereColumn('title', 'artist');
            })
            ->limit(500)
            ->get();

        if ($unclassifiedRows->isNotEmpty()) {
            $classifier = app(ContentClassifier::class);
            foreach ($unclassifiedRows as $row) {
                $type = $classifier->classify($row->title, $row->artist, $row->station?->name);
                if ($type !== ($row->content_type ?? '')) {
                    $row->forceFill(['content_type' => $type])->saveQuietly();
                }
            }
        }

        // Base query for music song history (excluding station IDs, ads, promos, sweepers, cue codes)
        $songHistoryQuery = RadioSongHistory::where('played_at', '>=', $startDate);
        if ($numericStationId !== null) {
            $songHistoryQuery->where('station_id', $numericStationId);
        }

        $totalPlays = (clone $songHistoryQuery)->count();

        // Music-only query for music charts and track counts
        $musicQuery = (clone $songHistoryQuery)->where('content_type', 'song');
        $uniqueSongs = (clone $musicQuery)->distinct('title')->count('title');

        $sanitizer = app(TrackSanitizer::class);

        $topSongs = (clone $musicQuery)
            ->select('title', 'artist', 'genre', 'artwork_url', DB::raw('count(*) as play_count'))
            ->groupBy('title', 'artist', 'genre', 'artwork_url')
            ->orderBy('play_count', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($item) use ($sanitizer) {
                $sanitized = $sanitizer->sanitize($item->title, $item->artist);

                return [
                    'title' => $sanitized['title'],
                    'artist' => $sanitized['artist'],
                    'genre' => $item->genre,
                    'artwork_url' => $item->artwork_url,
                    'play_count' => (int) $item->play_count,
                ];
            });

        $topArtists = (clone $musicQuery)
            ->select('artist', DB::raw('count(*) as play_count'))
            ->groupBy('artist')
            ->orderBy('play_count', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($item) use ($sanitizer) {
                return [
                    'artist' => $sanitizer->formatCasing($item->artist),
                    'play_count' => (int) $item->play_count,
                ];
            });

        // Query Top Genres distribution
        $topGenres = (clone $musicQuery)
            ->whereNotNull('genre')
            ->where('genre', '!=', '')
            ->select('genre', DB::raw('count(*) as play_count'))
            ->groupBy('genre')
            ->orderBy('play_count', 'desc')
            ->limit(6)
            ->get()
            ->map(function ($item) {
                return [
                    'genre' => $item->genre,
                    'play_count' => (int) $item->play_count,
                ];
            });

        // Base query for analytics trends
        $analyticsQuery = RadioStationAnalytics::where('recorded_at', '>=', $startDate);
        if ($numericStationId !== null) {
            $analyticsQuery->where('station_id', $numericStationId);
        }

        $peakListeners = (int) ((clone $analyticsQuery)->max('listeners_count') ?? 0);
        $avgListeners = (int) round((float) ((clone $analyticsQuery)->avg('listeners_count') ?? 0));

        $listenersTrend = (clone $analyticsQuery)
            ->select('recorded_at', 'listeners_count')
            ->orderBy('recorded_at', 'asc')
            ->get()
            ->map(fn ($item) => [
                'time' => $item->recorded_at->toIso8601String(),
                'listeners' => $item->listeners_count,
            ]);

        $allStations = RadioStation::select('id', 'name', 'health_status')->get();

        $stationBreakdown = $allStations->map(function ($station) use ($startDate) {
            $plays = RadioSongHistory::where('station_id', $station->id)
                ->where('played_at', '>=', $startDate)
                ->count();

            $peak = RadioStationAnalytics::where('station_id', $station->id)
                ->where('recorded_at', '>=', $startDate)
                ->max('listeners_count') ?? 0;

            $current = RadioStationAnalytics::where('station_id', $station->id)
                ->latest('recorded_at')
                ->value('listeners_count') ?? 0;

            return [
                'id' => $station->id,
                'name' => $station->name,
                'health_status' => $station->health_status,
                'total_plays' => $plays,
                'peak_listeners' => (int) $peak,
                'current_listeners' => (int) $current,
            ];
        });

        $contentBreakdown = [
            'song' => (clone $songHistoryQuery)->where('content_type', 'song')->count(),
            'station_id' => (clone $songHistoryQuery)->where('content_type', 'station_id')->count(),
            'ad_spot' => (clone $songHistoryQuery)->where('content_type', 'ad_spot')->count(),
            'promo' => (clone $songHistoryQuery)->where('content_type', 'promo')->count(),
            'sweeper' => (clone $songHistoryQuery)->where('content_type', 'sweeper')->count(),
            'cue_code' => (clone $songHistoryQuery)->where('content_type', 'cue_code')->count(),
        ];

        $topParentTracks = RadioTrack::orderBy('play_count', 'desc')
            ->limit(10)
            ->get(['canonical_title', 'canonical_artist', 'play_count']);

        return Inertia::render('radio/Analytics', [
            'filters' => [
                'timeframe' => $timeframe,
                'station_id' => $numericStationId ? (string) $numericStationId : 'all',
            ],
            'metrics' => [
                'total_plays' => $totalPlays,
                'unique_songs' => $uniqueSongs,
                'peak_listeners' => $peakListeners,
                'avg_listeners' => $avgListeners,
            ],
            'topSongs' => $topSongs,
            'topArtists' => $topArtists,
            'topGenres' => $topGenres,
            'topParentTracks' => $topParentTracks,
            'contentBreakdown' => $contentBreakdown,
            'listenersTrend' => $listenersTrend,
            'stationBreakdown' => $stationBreakdown,
            'stations' => $allStations->map(fn ($s) => [
                'id' => (string) $s->id,
                'name' => $s->name,
            ]),
        ]);
    }

    /**
     * Display integrations page.
     */
    public function integrations(): Response
    {
        $providers = [
            'stream' => [
                'azuracast' => [
                    'id' => 'azuracast',
                    'enabled' => filter_var(Setting::get('provider_azuracast_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
                ],
                'icecast' => [
                    'id' => 'icecast',
                    'enabled' => filter_var(Setting::get('provider_icecast_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
                ],
                'shoutcast' => [
                    'id' => 'shoutcast',
                    'enabled' => filter_var(Setting::get('provider_shoutcast_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
                ],
                'revma' => [
                    'id' => 'revma',
                    'enabled' => filter_var(Setting::get('provider_revma_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
                ],
                'radiojar' => [
                    'id' => 'radiojar',
                    'enabled' => filter_var(Setting::get('provider_radiojar_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
                ],
                'manual' => [
                    'id' => 'manual',
                    'enabled' => filter_var(Setting::get('provider_manual_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
                ],
            ],
            'metadata' => [
                'genius' => [
                    'id' => 'genius',
                    'enabled' => filter_var(Setting::get('provider_genius_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
                    'api_token' => Setting::get('genius_api_token', ''),
                ],
                'musixmatch' => [
                    'id' => 'musixmatch',
                    'enabled' => filter_var(Setting::get('provider_musixmatch_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
                    'api_key' => Setting::get('musixmatch_api_key', ''),
                ],
                'chartlyrics' => [
                    'id' => 'chartlyrics',
                    'enabled' => filter_var(Setting::get('provider_chartlyrics_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
                ],
                'xlocal' => [
                    'id' => 'xlocal',
                    'enabled' => filter_var(Setting::get('provider_xlocal_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
                ],
            ],
        ];

        return Inertia::render('radio/Integrations', [
            'providers' => $providers,
        ]);
    }

    /**
     * Update integration settings.
     */
    public function updateIntegrations(Request $request): RedirectResponse
    {
        $request->merge([
            'provider_azuracast_enabled' => $request->boolean('provider_azuracast_enabled'),
            'provider_icecast_enabled' => $request->boolean('provider_icecast_enabled'),
            'provider_shoutcast_enabled' => $request->boolean('provider_shoutcast_enabled'),
            'provider_revma_enabled' => $request->boolean('provider_revma_enabled'),
            'provider_radiojar_enabled' => $request->boolean('provider_radiojar_enabled'),
            'provider_manual_enabled' => $request->boolean('provider_manual_enabled'),
            'provider_genius_enabled' => $request->boolean('provider_genius_enabled'),
            'provider_musixmatch_enabled' => $request->boolean('provider_musixmatch_enabled'),
            'provider_chartlyrics_enabled' => $request->boolean('provider_chartlyrics_enabled'),
            'provider_xlocal_enabled' => $request->boolean('provider_xlocal_enabled'),
        ]);

        $validated = $request->validate([
            'provider_azuracast_enabled' => ['required', 'boolean'],
            'provider_icecast_enabled' => ['required', 'boolean'],
            'provider_shoutcast_enabled' => ['required', 'boolean'],
            'provider_revma_enabled' => ['required', 'boolean'],
            'provider_radiojar_enabled' => ['required', 'boolean'],
            'provider_manual_enabled' => ['required', 'boolean'],
            'provider_genius_enabled' => ['required', 'boolean'],
            'genius_api_token' => ['nullable', 'string', 'max:255'],
            'provider_musixmatch_enabled' => ['required', 'boolean'],
            'musixmatch_api_key' => ['nullable', 'string', 'max:255'],
            'provider_chartlyrics_enabled' => ['required', 'boolean'],
            'provider_xlocal_enabled' => ['required', 'boolean'],
        ]);

        foreach ($validated as $key => $value) {
            if (is_bool($value)) {
                Setting::set($key, $value ? 'true' : 'false');
            } else {
                Setting::set($key, $value ?? '');
            }
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Integration settings updated successfully.'),
        ]);

        return redirect()->back();
    }

    /**
     * Display plugins page.
     */
    public function plugins(): Response
    {
        return Inertia::render('radio/Plugins');
    }

    /**
     * Toggle a plugin status.
     */
    public function togglePlugin(Request $request): RedirectResponse
    {
        $request->validate([
            'plugin' => 'required|string|in:lyrics',
            'enabled' => 'required|boolean',
        ]);

        $plugin = $request->input('plugin');
        $enabled = $request->boolean('enabled');

        Setting::set($plugin.'_plugin_enabled', $enabled ? 'true' : 'false');

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $enabled ? __('Plugin enabled successfully.') : __('Plugin disabled successfully.'),
        ]);

        return redirect()->back();
    }
}
