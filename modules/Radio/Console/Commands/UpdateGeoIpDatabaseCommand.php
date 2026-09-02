<?php

namespace Modules\Radio\Console\Commands;

use App\Models\Setting;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Modules\Radio\Services\GeoIp\GeoIpService;
use PharData;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Throwable;

class UpdateGeoIpDatabaseCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'radio:update-geoip {--license-key= : Optional MaxMind license key to use} {--force : Force download even if file was recently updated}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Download and update the latest MaxMind GeoLite2-City IP geolocation database';

    /**
     * Execute the console command.
     */
    public function handle(GeoIpService $geoIpService): int
    {
        $this->info('Starting MaxMind GeoLite2-City database download/update...');

        $licenseKey = (string) ($this->option('license-key') ?: $geoIpService->getLicenseKey());

        if (empty($licenseKey)) {
            $this->error('Error: MaxMind License Key is not configured.');
            $this->line('Please provide a key via --license-key=, in Radio Settings, or via MAXMIND_LICENSE_KEY in .env');

            return Command::FAILURE;
        }

        $destPath = $geoIpService->getDatabasePath();
        $destDir = dirname($destPath);

        if (! is_dir($destDir)) {
            File::makeDirectory($destDir, 0755, true);
        }

        $downloadUrl = sprintf((string) config('radio.geoip.download_url'), urlencode($licenseKey));

        $tempTarGz = $destDir.DIRECTORY_SEPARATOR.'geolite2_download_'.uniqid().'.tar.gz';
        $tempExtractDir = $destDir.DIRECTORY_SEPARATOR.'geolite2_extract_'.uniqid();

        try {
            $this->line('Connecting to MaxMind download server...');

            $response = Http::timeout(180)
                ->withOptions(['sink' => $tempTarGz])
                ->get($downloadUrl);

            if ($response->status() === 401 || $response->status() === 403) {
                throw new Exception('MaxMind authentication failed. Please verify that your License Key is active and valid.');
            }

            if (! $response->successful()) {
                throw new Exception('Failed to download database from MaxMind. HTTP Status: '.$response->status());
            }

            if (! file_exists($tempTarGz) || filesize($tempTarGz) < 1024) {
                throw new Exception('Downloaded archive file is empty or invalid.');
            }

            $this->line('Decompressing and extracting GeoLite2-City archive...');

            if (! is_dir($tempExtractDir)) {
                File::makeDirectory($tempExtractDir, 0755, true);
            }

            // Extract the tar.gz archive using PHP PharData
            $phar = new PharData($tempTarGz);
            $phar->extractTo($tempExtractDir);

            // Locate the .mmdb file inside the extracted tree
            $extractedMmdb = $this->findMmdbFile($tempExtractDir);

            if ($extractedMmdb === null || ! file_exists($extractedMmdb)) {
                throw new Exception('Could not locate GeoLite2-City.mmdb inside the extracted archive.');
            }

            $mmdbSize = (int) (filesize($extractedMmdb) ?: 0);
            $this->line(sprintf('Found valid database file (%s). Installing atomically...', $this->formatBytes($mmdbSize)));

            // Atomic swap: Copy to temporary target first, then rename
            $tempDest = $destPath.'.tmp';
            File::copy($extractedMmdb, $tempDest);

            if (file_exists($destPath)) {
                @unlink($destPath);
            }

            rename($tempDest, $destPath);

            // Update metadata timestamps
            Setting::set('geoip_last_updated_at', now()->toIso8601String());
            Setting::set('geoip_downloading', 'false');
            Setting::set('geoip_download_started_at', null);

            $this->info('✓ MaxMind GeoLite2-City database successfully installed!');
            $this->line("Location: {$destPath}");
            $this->line('Database Size: '.$this->formatBytes($mmdbSize));

            Log::info('MaxMind GeoLite2-City database successfully updated.', [
                'path' => $destPath,
                'size_bytes' => $mmdbSize,
            ]);

            return Command::SUCCESS;
        } catch (Throwable $e) {
            $this->error('Failed to update GeoIP database: '.$e->getMessage());
            Log::error('MaxMind GeoIP update failed: '.$e->getMessage());

            return Command::FAILURE;
        } finally {
            // Cleanup temp files
            if (file_exists($tempTarGz)) {
                @unlink($tempTarGz);
            }

            if (is_dir($tempExtractDir)) {
                File::deleteDirectory($tempExtractDir);
            }
        }
    }

    /**
     * Recursively search for GeoLite2-City.mmdb inside the extracted folder.
     */
    protected function findMmdbFile(string $dir): ?string
    {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $item) {
            if ($item->isFile() && str_ends_with(strtolower($item->getFilename()), '.mmdb')) {
                return $item->getPathname();
            }
        }

        return null;
    }

    /**
     * Format bytes into human readable format.
     */
    protected function formatBytes(int $bytes, int $precision = 2): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB'];
        $power = min((int) floor(log($bytes, 1024)), count($units) - 1);

        return round($bytes / (1024 ** $power), $precision).' '.$units[$power];
    }
}
