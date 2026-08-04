<?php

namespace Modules\Radio\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Radio\Models\RadioMetadataCache;
use Modules\Radio\Models\RadioSanitizationRule;
use Modules\Radio\Models\RadioSongHistory;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Models\RadioStationAnalytics;
use Modules\Radio\Models\RadioTrack;
use Modules\Radio\Models\RadioTrackVariant;
use Modules\Radio\Services\Analytics\ItunesTrackLookup;
use Modules\Radio\Services\Analytics\TrackSanitizer;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

        $effectiveGenreRaw = "COALESCE(NULLIF(radio_song_history.genre, ''), NULLIF(radio_tracks.genre, ''), NULLIF(radio_track_variants.genre, ''))";

        // MySQL/MariaDB strict mode (ONLY_FULL_GROUP_BY) requires every column
        // referenced in the COALESCE below to appear in GROUP BY.
        $genreGroupBy = ['radio_song_history.genre', 'radio_tracks.genre', 'radio_track_variants.genre'];

        $topSongs = (clone $musicQuery)
            ->leftJoin('radio_tracks', 'radio_song_history.track_id', '=', 'radio_tracks.id')
            ->leftJoin('radio_track_variants', 'radio_song_history.track_variant_id', '=', 'radio_track_variants.id')
            ->select(
                'radio_song_history.title',
                'radio_song_history.artist',
                'radio_song_history.artwork_url',
                DB::raw("{$effectiveGenreRaw} as genre"),
                DB::raw('count(*) as play_count')
            )
            ->groupBy('radio_song_history.title', 'radio_song_history.artist', 'radio_song_history.artwork_url', ...$genreGroupBy)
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
            ->leftJoin('radio_tracks', 'radio_song_history.track_id', '=', 'radio_tracks.id')
            ->leftJoin('radio_track_variants', 'radio_song_history.track_variant_id', '=', 'radio_track_variants.id')
            ->whereNotNull(DB::raw($effectiveGenreRaw))
            ->select(DB::raw("{$effectiveGenreRaw} as genre"), DB::raw('count(*) as play_count'))
            ->groupBy(...$genreGroupBy)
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

        // Hourly Distribution for Peak Listening Heatmap (driver-aware hour extraction)
        $hourExpression = $this->hourSqlExpression();
        $hourlyDistribution = (clone $analyticsQuery)
            ->select(DB::raw("{$hourExpression} as hour"), DB::raw('ROUND(AVG(listeners_count)) as avg_listeners'))
            ->groupBy(DB::raw($hourExpression))
            ->orderBy('hour')
            ->get()
            ->map(fn ($item) => [
                'hour' => (int) $item->getAttribute('hour'),
                'avg_listeners' => (int) $item->getAttribute('avg_listeners'),
            ]);

        // Optimized single-query station breakdown (eliminating N+1)
        $allStations = RadioStation::select('id', 'name', 'health_status')->get();

        $playsPerStation = RadioSongHistory::where('played_at', '>=', $startDate)
            ->select('station_id', DB::raw('count(*) as count'))
            ->groupBy('station_id')
            ->pluck('count', 'station_id');

        $peakPerStation = RadioStationAnalytics::where('recorded_at', '>=', $startDate)
            ->select('station_id', DB::raw('max(listeners_count) as max_listeners'))
            ->groupBy('station_id')
            ->pluck('max_listeners', 'station_id');

        $currentPerStation = RadioStationAnalytics::select('station_id', 'listeners_count')
            ->orderBy('recorded_at', 'desc')
            ->get()
            ->unique('station_id')
            ->pluck('listeners_count', 'station_id');

        $stationBreakdown = $allStations->map(function ($station) use ($playsPerStation, $peakPerStation, $currentPerStation) {
            return [
                'id' => $station->id,
                'name' => $station->name,
                'health_status' => $station->health_status,
                'total_plays' => (int) ($playsPerStation[$station->id] ?? 0),
                'peak_listeners' => (int) ($peakPerStation[$station->id] ?? 0),
                'current_listeners' => (int) ($currentPerStation[$station->id] ?? 0),
            ];
        });

        $contentBreakdown = [
            'song' => (clone $songHistoryQuery)->where('content_type', 'song')->count(),
            'station_id' => (clone $songHistoryQuery)->where('content_type', 'station_id')->count(),
            'ad_spot' => (clone $songHistoryQuery)->where('content_type', 'ad_spot')->count(),
            'promo' => (clone $songHistoryQuery)->where('content_type', 'promo')->count(),
            'sweeper' => (clone $songHistoryQuery)->where('content_type', 'sweeper')->count(),
            'cue_code' => (clone $songHistoryQuery)->where('content_type', 'cue_code')->count(),
            'news' => (clone $songHistoryQuery)->where('content_type', 'news')->count(),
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
            'hourlyDistribution' => $hourlyDistribution,
            'stationBreakdown' => $stationBreakdown,
            'stations' => $allStations->map(fn ($s) => [
                'id' => (string) $s->id,
                'name' => $s->name,
            ]),
        ]);
    }

    /**
     * Build a driver-aware SQL expression extracting the 2-digit hour from the recorded_at column.
     * SQLite uses strftime(); MySQL/MariaDB use LPAD(HOUR()).
     *
     * @return literal-string
     */
    protected function hourSqlExpression(): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%H', recorded_at)"
            : "LPAD(HOUR(recorded_at), 2, '0')";
    }

    /**
     * Export radio analytics report as CSV stream.
     */
    public function exportAnalytics(Request $request): StreamedResponse
    {
        $timeframe = $request->query('timeframe', '24h');
        $stationIdParam = $request->query('station_id');

        $startDate = match ($timeframe) {
            '7d' => now()->subDays(7),
            '30d' => now()->subDays(30),
            default => now()->subHours(24),
        };

        $numericStationId = (is_numeric($stationIdParam) && (int) $stationIdParam > 0) ? (int) $stationIdParam : null;

        $fileName = 'radio_analytics_'.now()->format('Y-m-d_H-i').'.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ];

        $callback = function () use ($startDate, $numericStationId) {
            $file = fopen('php://output', 'w');

            if ($file === false) {
                return;
            }

            // Header section
            fputcsv($file, ['Radio Station Analytics Report']);
            fputcsv($file, ['Generated At', now()->toDateTimeString()]);
            fputcsv($file, []);

            // Play History section
            fputcsv($file, ['Play History (Song, Artist, Played At, Content Type)']);
            fputcsv($file, ['Station ID', 'Title', 'Artist', 'Content Type', 'Played At']);

            $query = RadioSongHistory::where('played_at', '>=', $startDate);
            if ($numericStationId !== null) {
                $query->where('station_id', $numericStationId);
            }

            $query->orderBy('played_at', 'desc')->chunk(500, function ($rows) use ($file) {
                foreach ($rows as $row) {
                    fputcsv($file, [
                        $row->station_id,
                        $row->title,
                        $row->artist,
                        $row->content_type,
                        $row->played_at->toDateTimeString(),
                    ]);
                }
            });

            fclose($file);
        };

        return response()->streamDownload($callback, $fileName, $headers);
    }

    /**
     * Get paginated unique items under a specific content classification type.
     */
    public function getClassificationItems(Request $request): JsonResponse
    {
        $type = $request->query('type', 'song');
        $search = $request->query('search');

        $query = RadioSongHistory::query()
            ->where('content_type', $type)
            ->select('title', 'artist', 'content_type', 'track_id')
            ->selectRaw('COUNT(*) as play_count')
            ->selectRaw('MAX(played_at) as last_played')
            ->groupBy('title', 'artist', 'content_type', 'track_id');

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('artist', 'like', "%{$search}%");
            });
        }

        $items = $query->orderByDesc('play_count')->paginate(15);

        // Items render immediately; the iTunes catalog suggestion lookup is
        // decoupled to a separate endpoint so a cold cache never blocks the
        // modal (each miss can take up to ~3s per request).
        $enhancedCollection = [];
        foreach ($items->items() as $item) {
            $enhancedCollection[] = [
                'title' => $item->title,
                'artist' => $item->artist,
                'content_type' => $item->content_type,
                'track_id' => $item->track_id,
                'play_count' => (int) $item->play_count,
                'last_played' => $item->getAttribute('last_played'),
                'catalog_match_found' => null,
                'suggested_type' => null,
                'matched_track_name' => null,
            ];
        }

        return response()->json([
            'data' => $enhancedCollection,
            'current_page' => $items->currentPage(),
            'last_page' => $items->lastPage(),
            'total' => $items->total(),
            'per_page' => $items->perPage(),
        ]);
    }

    /**
     * Resolve iTunes catalog suggestions for a set of items on the current page.
     *
     * This is the async companion to getClassificationItems. It performs the
     * (potentially slow) batch iTunes verification in a separate request so the
     * modal table renders immediately and suggestion badges hydrate in place.
     *
     * @param  list<array{title: string, artist: string}>  $tracks
     * @return array<int, array<string, mixed>>
     */
    protected function resolveSuggestions(array $tracks, string $type): array
    {
        $lookupResults = app(ItunesTrackLookup::class)->lookupMany($tracks);

        $suggestions = [];
        foreach ($tracks as $index => $track) {
            $rawResult = $lookupResults[$index] ?? null;
            $hasCatalogMatch = is_array($rawResult) && ! empty($rawResult['trackName']);

            $suggestedType = null;
            if ($type === 'song' && ! $hasCatalogMatch) {
                $suggestedType = 'ad_spot';
            } elseif ($type !== 'song' && $hasCatalogMatch) {
                $suggestedType = 'song';
            }

            $suggestions[] = [
                'title' => $track['title'],
                'artist' => $track['artist'],
                'catalog_match_found' => $hasCatalogMatch,
                'suggested_type' => $suggestedType,
                'matched_track_name' => $rawResult['trackName'] ?? null,
            ];
        }

        return $suggestions;
    }

    /**
     * Get iTunes catalog suggestions for items on the given classification page.
     */
    public function getClassificationSuggestions(Request $request): JsonResponse
    {
        $type = $request->query('type', 'song');
        $search = $request->query('search');
        $page = max(1, (int) $request->query('page', 1));

        $query = RadioSongHistory::query()
            ->where('content_type', $type)
            ->select('title', 'artist', 'content_type')
            ->selectRaw('COUNT(*) as play_count')
            ->groupBy('title', 'artist', 'content_type');

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('artist', 'like', "%{$search}%");
            });
        }

        $items = $query->orderByDesc('play_count')->paginate(15, ['title', 'artist'], 'page', $page);

        $tracks = [];
        foreach ($items->items() as $item) {
            $tracks[] = [
                'title' => $item->title,
                'artist' => $item->artist,
            ];
        }

        return response()->json([
            'suggestions' => $this->resolveSuggestions($tracks, $type),
            'current_page' => $items->currentPage(),
            'last_page' => $items->lastPage(),
        ]);
    }

    /**
     * Re-categorize metadata records and auto-create a dynamic sanitization rule.
     */
    public function recategorizeMetadata(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string',
            'artist' => 'required|string',
            'new_type' => 'required|string|in:song,ad_spot,sweeper,station_id,promo,cue_code,news',
        ]);

        $updatedCount = DB::transaction(function () use ($validated) {
            $count = RadioSongHistory::where('title', $validated['title'])
                ->where('artist', $validated['artist'])
                ->update(['content_type' => $validated['new_type']]);

            // Auto-create a dynamic sanitization rule for self-learning, but only
            // for music-ish types where the title is a track title worth
            // normalizing. Ad/spot/news/station-id titles are not songs; writing
            // them into the track_variant override map pollutes the sanitizer's
            // lookup and could rewrite unrelated text downstream.
            if (in_array($validated['new_type'], ['song', 'sweeper'], true)) {
                RadioSanitizationRule::updateOrCreate(
                    [
                        'rule_type' => 'track_variant',
                        'pattern_from' => mb_strtolower($validated['title']),
                    ],
                    [
                        'replacement_to' => $validated['title'],
                        'is_active' => true,
                        'notes' => "Re-categorized to {$validated['new_type']} by admin",
                    ]
                );
            }

            return $count;
        });

        return response()->json([
            'message' => 'Metadata re-categorized successfully.',
            'updated_records' => $updatedCount,
        ]);
    }

    /**
     * Merge secondary track items into a primary canonical track.
     */
    public function mergeTracks(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'primary_title' => 'required|string',
            'primary_artist' => 'required|string',
            'secondary_items' => 'required|array|min:1',
            'secondary_items.*.title' => 'required|string',
            'secondary_items.*.artist' => 'required|string',
        ]);

        $result = DB::transaction(function () use ($validated) {
            // Ensure primary canonical track exists with slug collision fallback
            $slugBase = $validated['primary_artist'].'-'.$validated['primary_title'];
            $primarySlug = Str::slug($slugBase) ?: 'track-'.md5($slugBase);

            $parentTrack = RadioTrack::firstOrCreate(
                ['slug' => $primarySlug],
                [
                    'canonical_title' => $validated['primary_title'],
                    'canonical_artist' => $validated['primary_artist'],
                    'genre' => 'Pop',
                    'play_count' => 0,
                ]
            );

            // Link any unassociated primary history records
            RadioSongHistory::where('title', $validated['primary_title'])
                ->where('artist', $validated['primary_artist'])
                ->whereNull('track_id')
                ->update(['track_id' => $parentTrack->id]);

            $mergedCount = 0;

            foreach ($validated['secondary_items'] as $item) {
                $count = RadioSongHistory::where('title', $item['title'])
                    ->where('artist', $item['artist'])
                    ->update([
                        'title' => $validated['primary_title'],
                        'artist' => $validated['primary_artist'],
                        'track_id' => $parentTrack->id,
                    ]);

                $mergedCount += $count;

                // Register variant
                RadioTrackVariant::firstOrCreate([
                    'track_id' => $parentTrack->id,
                    'variant_title' => $item['title'],
                    'variant_artist' => $item['artist'],
                ], [
                    'version_type' => 'original',
                    'play_count' => $count,
                ]);

                // Register sanitization override rule
                RadioSanitizationRule::updateOrCreate(
                    [
                        'rule_type' => 'artist_variant',
                        'pattern_from' => mb_strtolower($item['artist']),
                    ],
                    [
                        'replacement_to' => $validated['primary_artist'],
                        'is_active' => true,
                        'notes' => "Merged into canonical artist {$validated['primary_artist']}",
                    ]
                );
            }

            // Recalculate parent track play count
            $parentTrack->update([
                'play_count' => RadioSongHistory::where('track_id', $parentTrack->id)->count(),
            ]);

            return [
                'parent_track' => $parentTrack,
                'merged_count' => $mergedCount,
            ];
        });

        return response()->json([
            'message' => 'Tracks merged successfully.',
            'primary_track' => $result['parent_track'],
            'merged_records' => $result['merged_count'],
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
        $lastRunStr = Setting::get('auto_harvester_last_run_at');
        $lastRun = $lastRunStr ? Carbon::parse($lastRunStr) : null;
        $cronStatus = 'never';
        if ($lastRun) {
            $cronStatus = ($lastRun->diffInMinutes(now()) <= 10) ? 'healthy' : 'warning';
        }

        $scopeIds = $this->harvesterScopeIds();

        return Inertia::render('radio/Plugins', [
            'autoProbeSettings' => [
                'enabled' => filter_var(Setting::get('auto_probe_plugin_enabled', 'true'), FILTER_VALIDATE_BOOLEAN),
                'interval' => Setting::get('auto_probe_interval', '2m'),
                'scope_ids' => $scopeIds,
                'scope_stations' => $scopeIds === [] ? [] : $this->harvesterScopeStations($scopeIds),
                'last_run_at' => $lastRun?->toIso8601String(),
                'cron_status' => $cronStatus,
            ],
        ]);
    }

    /**
     * Search published stations for the harvester scope tag box.
     */
    public function searchHarvesterStations(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $exclude = array_filter(array_map('intval', $request->query('exclude', [])));

        $query = RadioStation::query()
            ->where('status', 'published')
            ->select('id', 'name', 'slug', 'logo_url')
            ->orderBy('name');

        if ($search !== '') {
            // Escape LIKE wildcards so a search of "%" or "_" matches literally
            // instead of expanding into a full-table pattern scan.
            $escaped = addcslashes($search, '%_\\');
            $query->where(function ($q) use ($escaped) {
                $q->where('name', 'like', "%{$escaped}%")
                    ->orWhere('slug', 'like', "%{$escaped}%");
            });
        }

        if ($exclude !== []) {
            $query->whereNotIn('id', $exclude);
        }

        $stations = $query->limit(8)->get()->map(fn (RadioStation $station): array => [
            'id' => $station->id,
            'name' => $station->name,
            'slug' => $station->slug,
            'logo_url' => $station->logo_url,
        ])->all();

        return response()->json(['stations' => $stations]);
    }

    /**
     * Toggle a plugin status.
     */
    public function togglePlugin(Request $request): RedirectResponse
    {
        $request->validate([
            'plugin' => 'required|string|in:lyrics,top_chart,auto_probe',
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

    /**
     * Update Metadata Harvester plugin settings.
     */
    public function updateHarvesterSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'interval' => 'required|string|in:1m,2m,5m',
            'scope_ids' => ['array', 'max:200'],
            'scope_ids.*' => ['integer'],
        ]);

        Setting::set('auto_probe_interval', $validated['interval']);
        Setting::set('auto_probe_scope_ids', (string) json_encode(array_values(array_unique($validated['scope_ids'] ?? []))));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Metadata Harvester settings updated successfully.'),
        ]);

        return redirect()->back();
    }

    /**
     * Parse the saved harvester station scope ids from settings.
     *
     * @return list<int>
     */
    protected function harvesterScopeIds(): array
    {
        $raw = Setting::get('auto_probe_scope_ids', '[]');
        $ids = json_decode((string) $raw, true);

        if (! is_array($ids)) {
            return [];
        }

        // Keep only scalar ints so a malformed/corrupted setting cannot crash
        // intval with an array argument.
        $ints = array_filter($ids, 'is_int');

        return array_values(array_unique($ints));
    }

    /**
     * Resolve station display data for the saved harvester scope ids.
     *
     * @param  list<int>  $scopeIds
     * @return list<array{id: int, name: string, slug: string, logo_url: string|null}>
     */
    protected function harvesterScopeStations(array $scopeIds): array
    {
        $stations = RadioStation::query()
            ->whereIn('id', $scopeIds)
            ->select('id', 'name', 'slug', 'logo_url')
            ->orderBy('name')
            ->get();

        $result = [];
        foreach ($stations as $station) {
            $result[] = [
                'id' => $station->id,
                'name' => $station->name,
                'slug' => $station->slug,
                'logo_url' => $station->logo_url,
            ];
        }

        return $result;
    }

    /**
     * Manually trigger Metadata Harvester execution.
     */
    public function triggerManualHarvest(): RedirectResponse
    {
        Artisan::call('radio:harvest-metadata', ['--force' => true]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Metadata Harvester triggered successfully for all published stations.'),
        ]);

        return redirect()->back();
    }

    /**
     * Get real-time report data for the Metadata Harvester.
     */
    public function harvesterReport(Request $request): JsonResponse
    {
        $scopeIds = $this->harvesterScopeIds();

        // Aggregate statistics
        $totalHarvests = RadioSongHistory::count();
        $uniqueTracks = DB::query()
            ->fromSub(
                RadioSongHistory::query()->select('title', 'artist')->distinct(),
                'distinct_tracks',
            )
            ->count();

        $lastRunStr = Setting::get('auto_harvester_last_run_at');
        $lastRun = $lastRunStr ? Carbon::parse($lastRunStr) : null;
        $cronStatus = 'never';
        if ($lastRun) {
            $cronStatus = ($lastRun->diffInMinutes(now()) <= 10) ? 'healthy' : 'warning';
        }

        // Station-level overview
        $stationsQuery = RadioStation::query()
            ->where('status', 'published')
            ->select('id', 'name', 'slug', 'logo_url', 'health_status', 'last_metadata_sync')
            ->orderBy('name')
            ->get();

        $stationHarvestCounts = RadioSongHistory::query()
            ->select('station_id', DB::raw('count(*) as aggregate'))
            ->groupBy('station_id')
            ->pluck('aggregate', 'station_id');

        $caches = RadioMetadataCache::query()
            ->whereIn('station_id', $stationsQuery->pluck('id'))
            ->get()
            ->keyBy('station_id');

        $stationDetails = [];
        foreach ($stationsQuery as $station) {
            $cache = $caches->get($station->id);
            $isInScope = in_array($station->id, $scopeIds, true);

            $stationDetails[] = [
                'id' => $station->id,
                'name' => $station->name,
                'slug' => $station->slug,
                'logo_url' => $station->logo_url,
                'health_status' => $station->health_status,
                'last_metadata_sync' => $station->last_metadata_sync?->toIso8601String(),
                'is_in_scope' => $isInScope,
                'total_harvests' => (int) ($stationHarvestCounts[$station->id] ?? 0),
                'current_song' => [
                    'title' => $cache->title ?? '—',
                    'artist' => $cache->artist ?? '—',
                    'listeners' => (int) ($cache->listeners ?? 0),
                    'artwork_url' => $cache?->artwork_url,
                    'updated_at' => $cache?->updated_at?->toIso8601String(),
                ],
            ];
        }

        // Recent Harvest Activity Log Feed
        $search = trim((string) $request->query('search', ''));
        $stationIdFilter = $request->query('station_id') ? (int) $request->query('station_id') : null;

        $historyQuery = RadioSongHistory::query()
            ->with(['station:id,name,slug,logo_url'])
            ->latest('played_at');

        if ($stationIdFilter) {
            $historyQuery->where('station_id', $stationIdFilter);
        }

        if ($search !== '') {
            $escaped = addcslashes($search, '%_\\');
            $historyQuery->where(function ($q) use ($escaped) {
                $q->where('title', 'like', "%{$escaped}%")
                    ->orWhere('artist', 'like', "%{$escaped}%")
                    ->orWhere('album', 'like', "%{$escaped}%");
            });
        }

        $recentLogs = $historyQuery->paginate(25);

        return response()->json([
            'overview' => [
                'total_harvests' => $totalHarvests,
                'unique_tracks' => $uniqueTracks,
                'monitored_stations_count' => count($scopeIds),
                'total_published_stations' => $stationsQuery->count(),
                'last_run_at' => $lastRun?->toIso8601String(),
                'cron_status' => $cronStatus,
            ],
            'stations' => $stationDetails,
            'recent_logs' => $recentLogs,
        ]);
    }
}
