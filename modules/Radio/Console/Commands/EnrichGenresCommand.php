<?php

namespace Modules\Radio\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Modules\Radio\Models\RadioSongHistory;
use Modules\Radio\Models\RadioTrack;
use Modules\Radio\Models\RadioTrackVariant;
use Modules\Radio\Services\Analytics\ItunesTrackLookup;
use Modules\Radio\Services\Analytics\TrackSanitizer;

class EnrichGenresCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'radio:enrich-genres {--force : Re-fetch genre from iTunes even if already set}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Backfill missing genres in radio_song_history, radio_tracks, and radio_track_variants using database propagation and iTunes search';

    /**
     * Execute the console command.
     */
    public function handle(ItunesTrackLookup $lookup, TrackSanitizer $sanitizer): int
    {
        $this->info('Starting genre enrichment & backfill process...');

        // Step 1: Propagate existing genres within DB
        $propagated = $this->propagateDatabaseGenres();
        $this->info("Step 1 complete: Propagated genres for {$propagated} history and track records from existing database entries.");

        // Step 2: Identify unique (title, artist) pairs needing external lookup
        $force = (bool) $this->option('force');

        $query = RadioSongHistory::where('content_type', 'song');
        if (! $force) {
            $query->where(function ($q) {
                $q->whereNull('genre')->orWhere('genre', '');
            });
        }

        $enrichedCount = 0;
        $seen = [];
        $tracksToLookup = [];
        $trackIndexMap = [];
        $batchSize = 50;

        // Stream the source rows with a lazy cursor and dedupe in memory instead
        // of SELECT DISTINCT ... get(), which materializes every unique pair on
        // an unbounded history table before any lookup happens.
        $records = $query->select('title', 'artist')->lazy(200);

        $totalSongs = 0;

        foreach ($records as $item) {
            $sanitized = $sanitizer->sanitize($item->title, $item->artist);
            $cleanTitle = $sanitized['title'];
            $cleanArtist = $sanitized['artist'];

            $dedupeKey = mb_strtolower($cleanArtist).'|'.mb_strtolower($cleanTitle);
            if (isset($seen[$dedupeKey])) {
                continue;
            }
            $seen[$dedupeKey] = true;
            $totalSongs++;

            $index = count($tracksToLookup);
            $tracksToLookup[] = ['title' => $cleanTitle, 'artist' => $cleanArtist];
            $trackIndexMap[$index] = [
                'original_title' => $item->title,
                'original_artist' => $item->artist,
                'clean_title' => $cleanTitle,
                'clean_artist' => $cleanArtist,
            ];

            if (count($tracksToLookup) < $batchSize) {
                continue;
            }

            $this->processLookupBatch($tracksToLookup, $trackIndexMap, $lookup, $sanitizer, $force, $enrichedCount);
            $tracksToLookup = [];
            $trackIndexMap = [];
        }

        // Drain the final partial batch
        if ($tracksToLookup !== []) {
            $this->processLookupBatch($tracksToLookup, $trackIndexMap, $lookup, $sanitizer, $force, $enrichedCount);
        }

        $this->info("Step 2: Found {$totalSongs} unique song history entries to check via iTunes.");

        if ($totalSongs === 0) {
            $this->info('All song history entries already have genres populated.');

            return self::SUCCESS;
        }

        $this->info("Genre enrichment complete! Updated {$enrichedCount} song history entries with enriched genres.");

        return self::SUCCESS;
    }

    /**
     * Run a pooled iTunes lookup for one batch of tracks and persist any genres found.
     *
     * @param  list<array{title: string, artist: string}>  $tracksToLookup
     * @param  array<int, array{original_title: string, original_artist: string, clean_title: string, clean_artist: string}>  $trackIndexMap
     */
    protected function processLookupBatch(
        array $tracksToLookup,
        array $trackIndexMap,
        ItunesTrackLookup $lookup,
        TrackSanitizer $sanitizer,
        bool $force,
        int &$enrichedCount
    ): void {
        $lookupResults = $lookup->lookupMany($tracksToLookup);

        foreach ($lookupResults as $idx => $result) {
            $meta = $trackIndexMap[$idx] ?? null;
            if (! $meta) {
                continue;
            }

            $genre = null;
            if (is_array($result) && ! empty($result['primaryGenreName'])) {
                $genre = (string) $result['primaryGenreName'];
            }

            $baseTitle = $sanitizer->extractBaseTitle($meta['clean_title']);

            // Fallback attempt: if the primary lookup failed (miss or error),
            // retry with the base title stripped of version/feature tags.
            if (! $genre && $baseTitle !== $meta['clean_title']) {
                $fallbackRes = $lookup->lookup($baseTitle, $meta['clean_artist']);
                if (is_array($fallbackRes) && ! empty($fallbackRes['primaryGenreName'])) {
                    $genre = (string) $fallbackRes['primaryGenreName'];
                }
            }

            if (! $genre) {
                continue;
            }

            // Only touch records that still lack a genre unless forcing.
            $blankGenre = fn ($q) => $q->where(function ($q) {
                $q->whereNull('genre')->orWhere('genre', '');
            });

            // Update radio_song_history
            $updatedRows = RadioSongHistory::where('title', $meta['original_title'])
                ->where('artist', $meta['original_artist'])
                ->when(! $force, $blankGenre)
                ->update(['genre' => $genre]);

            // Update radio_tracks
            RadioTrack::where('canonical_title', $baseTitle)
                ->where('canonical_artist', $meta['clean_artist'])
                ->when(! $force, $blankGenre)
                ->update(['genre' => $genre]);

            // Update radio_track_variants
            RadioTrackVariant::where('variant_title', $meta['clean_title'])
                ->where('variant_artist', $meta['clean_artist'])
                ->when(! $force, $blankGenre)
                ->update(['genre' => $genre]);

            $enrichedCount += (int) $updatedRows;
        }
    }

    /**
     * Propagate genres between radio_tracks/radio_track_variants and radio_song_history inside the database.
     */
    protected function propagateDatabaseGenres(): int
    {
        $updated = 0;

        // 1. Copy genre from radio_tracks to radio_song_history
        RadioSongHistory::where(function ($q) {
            $q->whereNull('genre')->orWhere('genre', '');
        })
            ->whereNotNull('track_id')
            ->whereHas('track', fn ($q) => $q->whereNotNull('genre')->where('genre', '!=', ''))
            ->with('track')
            ->chunkById(200, function ($histories) use (&$updated) {
                foreach ($histories as $history) {
                    if ($history->track?->genre) {
                        $history->update(['genre' => $history->track->genre]);
                        $updated++;
                    }
                }
            });

        // 2. Copy genre from radio_track_variants to radio_song_history
        RadioSongHistory::where(function ($q) {
            $q->whereNull('genre')->orWhere('genre', '');
        })
            ->whereNotNull('track_variant_id')
            ->whereHas('variant', fn ($q) => $q->whereNotNull('genre')->where('genre', '!=', ''))
            ->with('variant')
            ->chunkById(200, function ($histories) use (&$updated) {
                foreach ($histories as $history) {
                    if ($history->variant?->genre) {
                        $history->update(['genre' => $history->variant->genre]);
                        $updated++;
                    }
                }
            });

        // 3. Copy genre from radio_song_history to radio_tracks
        RadioTrack::where(function ($q) {
            $q->whereNull('genre')->orWhere('genre', '');
        })
            ->whereHas('histories', fn ($q) => $q->whereNotNull('genre')->where('genre', '!=', ''))
            ->chunkById(200, function ($tracks) use (&$updated) {
                foreach ($tracks as $track) {
                    $firstHistoryGenre = $track->histories()
                        ->whereNotNull('genre')
                        ->where('genre', '!=', '')
                        ->value('genre');

                    if ($firstHistoryGenre) {
                        $track->update(['genre' => $firstHistoryGenre]);
                        $updated++;
                    }
                }
            });

        // 4. Copy genre from radio_song_history to radio_track_variants
        RadioTrackVariant::where(function ($q) {
            $q->whereNull('genre')->orWhere('genre', '');
        })
            ->whereHas('histories', fn ($q) => $q->whereNotNull('genre')->where('genre', '!=', ''))
            ->chunkById(200, function ($variants) use (&$updated) {
                foreach ($variants as $variant) {
                    $firstHistoryGenre = $variant->histories()
                        ->whereNotNull('genre')
                        ->where('genre', '!=', '')
                        ->value('genre');

                    if ($firstHistoryGenre) {
                        $variant->update(['genre' => $firstHistoryGenre]);
                        $updated++;
                    }
                }
            });

        return $updated;
    }
}
