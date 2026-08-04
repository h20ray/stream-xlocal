<?php

namespace Modules\Radio\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Modules\Radio\Models\RadioLyricsCache;

class ClearLyricsCacheCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'radio:clear-lyrics-cache
                            {--artist= : Clear lyrics cache for a specific artist}
                            {--title= : Clear lyrics cache for a specific track title}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clear cached lyrics from the database and file storage cache';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $artist = trim((string) $this->option('artist'));
        $title = trim((string) $this->option('title'));

        if ($artist !== '' || $title !== '') {
            $this->info("Clearing lyrics cache for artist '{$artist}' / title '{$title}'...");

            $query = RadioLyricsCache::query();
            if ($artist !== '') {
                $query->whereRaw('LOWER(artist) = ?', [mb_strtolower($artist)]);
            }
            if ($title !== '') {
                $query->whereRaw('LOWER(title) = ?', [mb_strtolower($title)]);
            }

            $deletedCount = $query->delete();
            $this->info("Cleared {$deletedCount} database lyrics cache entry(ies).");

            return self::SUCCESS;
        }

        $this->info('Clearing all lyrics database cache entries...');
        $deletedCount = RadioLyricsCache::count();
        RadioLyricsCache::truncate();
        $this->info("Truncated {$deletedCount} database lyrics cache record(s).");

        $this->info('Clearing file storage lyrics cache (preserving uploaded .lrc library)...');
        $providers = ['xlocal', 'musixmatch', 'chartlyrics', 'genius', 'auto'];
        $clearedDirs = 0;

        foreach ($providers as $provider) {
            $path = 'lyrics/'.$provider;
            if (Storage::disk('local')->exists($path)) {
                Storage::disk('local')->deleteDirectory($path);
                $clearedDirs++;
            }
        }

        $this->info("Cleared {$clearedDirs} file storage lyrics cache directory(ies).");
        $this->info('Lyrics cache cleared successfully.');

        return self::SUCCESS;
    }
}
