<?php

namespace Modules\Radio\Console\Commands;

use Illuminate\Console\Command;
use Modules\Radio\Models\RadioSongHistory;
use Modules\Radio\Services\Analytics\ContentClassifier;
use Modules\Radio\Services\Analytics\TrackSanitizer;

class ClassifyHistoryCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'radio:classify-history {--force : Re-classify all rows even if already classified}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Classify non-song content (ads, promos, sweepers, station IDs) and sanitize metadata in radio_song_history';

    /**
     * Execute the console command.
     */
    public function handle(ContentClassifier $classifier, TrackSanitizer $sanitizer): int
    {
        $this->info('Starting classification & sanitization of radio_song_history...');

        $query = RadioSongHistory::with('station');
        if (! $this->option('force')) {
            $query->where(function ($q) {
                $q->whereNull('content_type')
                    ->orWhere('content_type', 'song');
            });
        }

        $total = $query->count();
        $this->info("Found {$total} history entries to inspect.");

        $classifiedCount = 0;
        $sanitizedCount = 0;

        $query->chunk(200, function ($rows) use ($classifier, $sanitizer, &$classifiedCount, &$sanitizedCount) {
            foreach ($rows as $row) {
                $stationName = $row->station?->name;
                $newType = $classifier->classify($row->title, $row->artist, $stationName);
                $sanitized = $sanitizer->sanitize($row->title, $row->artist);

                $updated = false;
                if ($row->content_type !== $newType) {
                    $row->content_type = $newType;
                    $classifiedCount++;
                    $updated = true;
                }

                if ($row->title !== $sanitized['title'] || $row->artist !== $sanitized['artist']) {
                    $row->title = $sanitized['title'];
                    $row->artist = $sanitized['artist'];
                    $sanitizedCount++;
                    $updated = true;
                }

                if ($updated) {
                    $row->saveQuietly();
                }
            }
        });

        $this->info("Completed: {$classifiedCount} entries re-classified, {$sanitizedCount} entries metadata sanitized.");

        return self::SUCCESS;
    }
}
