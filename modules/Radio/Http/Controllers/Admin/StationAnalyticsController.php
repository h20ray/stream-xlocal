<?php

namespace Modules\Radio\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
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
use Modules\Radio\Services\Analytics\ContentClassifier;
use Modules\Radio\Services\Analytics\ItunesTrackLookup;
use Modules\Radio\Services\Analytics\TopChartService;
use Modules\Radio\Services\Analytics\TrackSanitizer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StationAnalyticsController extends Controller
{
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

        $allStations = RadioStation::select('id', 'name', 'health_status')->get();

        $playsPerStation = RadioSongHistory::where('played_at', '>=', $startDate)
            ->select('station_id', DB::raw('count(*) as count'))
            ->groupBy('station_id')
            ->pluck('count', 'station_id');

        $peakPerStation = RadioStationAnalytics::where('recorded_at', '>=', $startDate)
            ->select('station_id', DB::raw('max(listeners_count) as max_listeners'))
            ->groupBy('station_id')
            ->pluck('max_listeners', 'station_id');

        $currentPerStation = RadioMetadataCache::query()
            ->pluck('listeners', 'station_id');

        if ($currentPerStation->isEmpty()) {
            $latestIds = RadioStationAnalytics::query()
                ->selectRaw('MAX(id) as latest_id')
                ->groupBy('station_id');

            $currentPerStation = RadioStationAnalytics::query()
                ->whereIn('id', $latestIds)
                ->pluck('listeners_count', 'station_id');
        }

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

        $contentCounts = (clone $songHistoryQuery)
            ->select('content_type', DB::raw('count(*) as aggregate'))
            ->groupBy('content_type')
            ->pluck('aggregate', 'content_type');

        $contentBreakdown = [
            'song' => (int) ($contentCounts['song'] ?? 0),
            'station_id' => (int) ($contentCounts['station_id'] ?? 0),
            'ad_spot' => (int) ($contentCounts['ad_spot'] ?? 0),
            'promo' => (int) ($contentCounts['promo'] ?? 0),
            'sweeper' => (int) ($contentCounts['sweeper'] ?? 0),
            'cue_code' => (int) ($contentCounts['cue_code'] ?? 0),
            'news' => (int) ($contentCounts['news'] ?? 0),
        ];

        // Top canonical tracks, scoped to the same timeframe/station as the
        // other widgets so the "Top Tracks" card agrees with the rest of the
        // dashboard instead of ranking the all-time table.
        $topParentTrackRows = RadioSongHistory::where('content_type', 'song')
            ->where('played_at', '>=', $startDate)
            ->when($numericStationId !== null, fn ($q) => $q->where('station_id', $numericStationId))
            ->whereNotNull('track_id')
            ->select('track_id', DB::raw('count(*) as play_count'))
            ->groupBy('track_id')
            ->orderBy('play_count', 'desc')
            ->limit(10)
            ->get();

        $tracksById = RadioTrack::whereIn('id', $topParentTrackRows->pluck('track_id')->all())
            ->get()
            ->keyBy('id');

        $topParentTracks = $topParentTrackRows->map(function ($item) use ($tracksById) {
            $track = $tracksById->get($item->track_id);

            return [
                'canonical_title' => $track->canonical_title ?? 'Unknown',
                'canonical_artist' => $track->canonical_artist ?? 'Unknown',
                'play_count' => (int) $item->play_count,
            ];
        });

        $geographicBreakdown = [
            'cities' => RadioStation::public()
                ->whereNotNull('city')
                ->where('city', '!=', '')
                ->when($numericStationId !== null, fn ($q) => $q->where('id', $numericStationId))
                ->select('city', DB::raw('count(*) as count'))
                ->groupBy('city')
                ->orderByDesc('count')
                ->limit(8)
                ->get()
                ->map(fn ($item) => [
                    'name' => (string) $item->city,
                    'count' => (int) $item->getAttribute('count'),
                ]),
            'countries' => RadioStation::public()
                ->whereNotNull('country')
                ->where('country', '!=', '')
                ->when($numericStationId !== null, fn ($q) => $q->where('id', $numericStationId))
                ->select('country', DB::raw('count(*) as count'))
                ->groupBy('country')
                ->orderByDesc('count')
                ->limit(8)
                ->get()
                ->map(fn ($item) => [
                    'name' => (string) $item->country,
                    'count' => (int) $item->getAttribute('count'),
                ]),
        ];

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
            'geographicBreakdown' => $geographicBreakdown,
            'stations' => $allStations->map(fn ($s) => [
                'id' => (string) $s->id,
                'name' => $s->name,
            ]),
        ]);
    }

    /**
     * @return literal-string
     */
    protected function hourSqlExpression(): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%H', recorded_at)"
            : "LPAD(HOUR(recorded_at), 2, '0')";
    }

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

            fputcsv($file, ['Radio Station Analytics Report']);
            fputcsv($file, ['Generated At', now()->toDateTimeString()]);
            fputcsv($file, []);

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

    protected function quickSuggestType(string $title, string $artist, string $currentType): ?string
    {
        $cleanTitle = trim($title);
        $cleanArtist = trim($artist);

        if ($currentType === 'song') {
            $classifier = app(ContentClassifier::class);
            $classified = $classifier->classify($cleanTitle, $cleanArtist);

            if ($classified !== 'song' && $classified !== 'unknown') {
                return $classified;
            }

            return null;
        }

        $exists = RadioTrack::where('canonical_title', $cleanTitle)->where('canonical_artist', $cleanArtist)->exists()
            || RadioTrackVariant::where('variant_title', $cleanTitle)->where('variant_artist', $cleanArtist)->exists();

        if ($exists) {
            return 'song';
        }

        return null;
    }

    /**
     * Build the annotated row set for a content type, with per-row quick
     * classification. The classification pass is O(distinct rows) with per-row
     * DB probes, so the result is cached for a short window and shared by the
     * suggestions endpoints. Cache is keyed by type + search so a
     * recategorization is picked up after the TTL elapses.
     *
     * Every distinct row of the type is returned (not only rows that need a
     * suggestion): the suggestions endpoint lists the full set with per-row
     * catalog resolution, while only the rows whose suggested_type differs from
     * the current type are actionable suggestions.
     *
     * @return list<array{title: string|null, artist: string|null, suggested_type: string|null, play_count: int}>
     */
    protected function suggestionRows(string $type, string $search): array
    {
        $cacheKey = 'radio:analytics:suggestions:'.md5($type.'|'.$search);

        return Cache::remember($cacheKey, 60, function () use ($type, $search) {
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

            $rows = [];

            foreach ($query->orderByDesc('play_count')->get() as $item) {
                $rows[] = [
                    'title' => $item->title,
                    'artist' => $item->artist,
                    'suggested_type' => $this->quickSuggestType($item->title, $item->artist ?? '', $type),
                    'play_count' => (int) $item->play_count,
                ];
            }

            return $rows;
        });
    }

    public function getClassificationItems(Request $request): JsonResponse
    {
        $type = $request->query('type', 'song');
        $search = $request->string('search')->toString();
        $onlySuggestions = $request->boolean('only_suggestions');
        $page = max(1, (int) $request->query('page', 1));
        $perPage = 15;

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

        if ($onlySuggestions) {
            // Actionable suggestions only: rows whose quick-classification
            // differs from the current type. The suggestions endpoint, by
            // contrast, lists every row of the type.
            $candidates = array_values(array_filter(
                $this->suggestionRows($type, $search),
                fn ($row) => $row['suggested_type'] !== null && $row['suggested_type'] !== $type,
            ));

            $total = count($candidates);
            $lastPage = max(1, (int) ceil($total / $perPage));
            $currentPage = min($page, $lastPage);
            $offset = ($currentPage - 1) * $perPage;
            $pageData = array_slice($candidates, $offset, $perPage);

            $pageTracks = array_map(fn ($i) => ['title' => $i['title'], 'artist' => $i['artist']], $pageData);
            if (! empty($pageTracks)) {
                // Merge iTunes catalog results by INDEX, not by a "artist|title"
                // string key — identical title/artist pairs (same song played on
                // multiple stations) share the same key and would overwrite each
                // other's match data.
                $pageResolved = $this->resolveSuggestions($pageTracks, $type);

                foreach ($pageData as $index => &$item) {
                    $sug = $pageResolved[$index] ?? null;

                    if ($sug !== null) {
                        $item['catalog_match_found'] = $sug['catalog_match_found'];
                        $item['suggested_type'] = $sug['suggested_type'] ?? $item['suggested_type'];
                        $item['matched_track_name'] = $sug['matched_track_name'];
                    } else {
                        $item['catalog_match_found'] = false;
                        $item['matched_track_name'] = null;
                    }
                }
                unset($item);
            }

            return response()->json([
                'data' => $pageData,
                'current_page' => $currentPage,
                'last_page' => $lastPage,
                'total' => $total,
                'per_page' => $perPage,
                'total_suggestions_count' => $total,
            ]);
        }

        $items = $query->orderByDesc('play_count')->paginate($perPage, ['*'], 'page', $page);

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
     * @param  list<array{title: string, artist: string}>  $tracks
     * @return list<array{title: string, artist: string, catalog_match_found: bool, suggested_type: string|null, matched_track_name: string|null}>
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

    public function getClassificationSuggestions(Request $request): JsonResponse
    {
        $type = $request->query('type', 'song');
        $search = $request->string('search')->toString();
        $page = max(1, (int) $request->query('page', 1));
        $perPage = 15;

        // Same cached row set as the only_suggestions branch of
        // getClassificationItems, so both endpoints paginate over identical
        // data. Every row of the type is listed here (with per-row catalog
        // resolution); totalSuggestionsCount counts only the rows that need
        // recategorization.
        $rows = $this->suggestionRows($type, $search);

        $totalSuggestionsCount = count(array_filter(
            $rows,
            fn ($row) => $row['suggested_type'] !== null && $row['suggested_type'] !== $type,
        ));
        $lastPage = max(1, (int) ceil(count($rows) / $perPage));
        $currentPage = min($page, $lastPage);
        $offset = ($currentPage - 1) * $perPage;
        $pageSlice = array_slice($rows, $offset, $perPage);

        $pageTracks = array_map(fn ($i) => ['title' => $i['title'], 'artist' => $i['artist']], $pageSlice);

        $pageSuggestions = $this->resolveSuggestions($pageTracks, $type);

        return response()->json([
            'suggestions' => $pageSuggestions,
            'current_page' => $currentPage,
            'last_page' => $lastPage,
            'total_suggestions_count' => $totalSuggestionsCount,
        ]);
    }

    public function recategorizeMetadata(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string',
            'artist' => 'nullable|string',
            'new_type' => 'required|string|in:song,ad_spot,sweeper,station_id,promo,cue_code,news',
        ]);

        $updatedCount = DB::transaction(function () use ($validated) {
            $artist = $validated['artist'] ?? '';
            $title = $validated['title'];

            $query = RadioSongHistory::where(function ($q) use ($title, $artist) {
                $q->where('title', $title);
                if (empty($artist)) {
                    $q->where(function ($sub) {
                        $sub->whereNull('artist')->orWhere('artist', '');
                    });
                } else {
                    $q->where('artist', $artist);
                }
            });

            $parentTrack = RadioTrack::where('canonical_title', $title)
                ->when(
                    ! empty($artist),
                    fn ($q) => $q->where('canonical_artist', $artist),
                    fn ($q) => $q->where(fn ($sub) => $sub->whereNull('canonical_artist')->orWhere('canonical_artist', ''))
                )
                ->first();

            if ($parentTrack) {
                $query->orWhere('track_id', $parentTrack->id);

                $parentTrack->update([
                    'is_chart_excluded' => $validated['new_type'] !== 'song',
                ]);
            }

            $count = $query->update(['content_type' => $validated['new_type']]);

            $cleanTitleKey = mb_strtolower(trim($title));
            $pairKey = ! empty($artist) ? "{$cleanTitleKey}|".mb_strtolower(trim($artist)) : $cleanTitleKey;

            if ($validated['new_type'] === 'song') {
                RadioSanitizationRule::where('rule_type', 'content_type_override')
                    ->whereIn('pattern_from', [$pairKey, $cleanTitleKey])
                    ->delete();

                RadioSanitizationRule::updateOrCreate(
                    [
                        'rule_type' => 'track_variant',
                        'pattern_from' => $cleanTitleKey,
                    ],
                    [
                        'replacement_to' => $title,
                        'is_active' => true,
                        'notes' => "Re-categorized to {$validated['new_type']} by admin",
                    ]
                );
            } else {
                RadioSanitizationRule::updateOrCreate(
                    [
                        'rule_type' => 'content_type_override',
                        'pattern_from' => $pairKey,
                    ],
                    [
                        'replacement_to' => $validated['new_type'],
                        'is_active' => true,
                        'notes' => "Excluded/Re-categorized to {$validated['new_type']} by admin",
                    ]
                );

                if ($validated['new_type'] === 'sweeper') {
                    RadioSanitizationRule::updateOrCreate(
                        [
                            'rule_type' => 'track_variant',
                            'pattern_from' => $cleanTitleKey,
                        ],
                        [
                            'replacement_to' => $title,
                            'is_active' => true,
                            'notes' => "Re-categorized to {$validated['new_type']} by admin",
                        ]
                    );
                }
            }

            return $count;
        });

        // Invalidate dynamic sanitization rules and Top Chart cached rankings
        // so changes reflect immediately.
        TrackSanitizer::flushCache();
        TopChartService::flushCache();

        return response()->json([
            'message' => 'Metadata re-categorized successfully.',
            'updated_records' => $updatedCount,
        ]);
    }

    public function mergeTracks(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'primary_title' => 'required|string',
            'primary_artist' => 'nullable|string',
            'secondary_items' => 'required|array|min:1',
            'secondary_items.*.title' => 'required|string',
            'secondary_items.*.artist' => 'nullable|string',
        ]);

        $result = DB::transaction(function () use ($validated) {
            $primaryArtist = $validated['primary_artist'] ?? '';
            $slugBase = $primaryArtist !== '' ? $primaryArtist.'-'.$validated['primary_title'] : $validated['primary_title'];
            $primarySlug = Str::slug($slugBase) ?: 'track-'.md5($slugBase);

            $parentTrack = RadioTrack::firstOrCreate(
                ['slug' => $primarySlug],
                [
                    'canonical_title' => $validated['primary_title'],
                    'canonical_artist' => $primaryArtist,
                    'genre' => 'Pop',
                    'play_count' => 0,
                ]
            );

            $query = RadioSongHistory::where('title', $validated['primary_title'])
                ->whereNull('track_id');
            if (empty($primaryArtist)) {
                $query->where(function ($q) {
                    $q->whereNull('artist')->orWhere('artist', '');
                });
            } else {
                $query->where('artist', $primaryArtist);
            }
            $query->update(['track_id' => $parentTrack->id]);

            $mergedCount = 0;

            foreach ($validated['secondary_items'] as $item) {
                $itemArtist = $item['artist'] ?? '';
                $itemQuery = RadioSongHistory::where('title', $item['title']);
                if (empty($itemArtist)) {
                    $itemQuery->where(function ($q) {
                        $q->whereNull('artist')->orWhere('artist', '');
                    });
                } else {
                    $itemQuery->where('artist', $itemArtist);
                }

                $count = $itemQuery->update([
                    'title' => $validated['primary_title'],
                    'artist' => $primaryArtist,
                    'track_id' => $parentTrack->id,
                ]);

                $mergedCount += $count;

                RadioTrackVariant::firstOrCreate([
                    'track_id' => $parentTrack->id,
                    'variant_title' => $item['title'],
                    'variant_artist' => $itemArtist,
                ], [
                    'version_type' => 'original',
                    'play_count' => $count,
                ]);

                if ($itemArtist !== '') {
                    RadioSanitizationRule::updateOrCreate(
                        [
                            'rule_type' => 'artist_variant',
                            'pattern_from' => mb_strtolower($itemArtist),
                        ],
                        [
                            'replacement_to' => $primaryArtist,
                            'is_active' => true,
                            'notes' => "Merged into canonical artist {$primaryArtist}",
                        ]
                    );
                }
            }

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
}
