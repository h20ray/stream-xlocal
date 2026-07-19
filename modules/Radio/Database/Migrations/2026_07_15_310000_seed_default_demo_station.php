<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    private const ASSETS_DIR = __DIR__.'/../Seeds/assets';

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Only seed on a fresh database (exclude soft-deleted records)
        if (DB::table('radio_stations')->whereNull('deleted_at')->count() > 0) {
            return;
        }

        // 1. Ensure "Music" category exists
        $categoryId = $this->findOrCreateTaxonomy('category', 'Music', 'music',
            'General music programming across various genres');

        // 2. Ensure "Top 40 / CHR" genre exists
        $genreId = $this->findOrCreateTaxonomy('genre', 'Top 40 / CHR', 'top-40-chr');

        // 3. Copy seed images into public storage
        $disk = Storage::disk('public');
        $logoPath = $this->copyAsset($disk, 'tujuhcahaya-logo.png', 'radio/logos');
        $bannerPath = $this->copyAsset($disk, 'tujuhcahaya-banner.png', 'radio/banners');

        // 4. Create the station with real data
        $stationId = DB::table('radio_stations')->insertGetId([
            'provider' => 'azuracast',
            'name' => 'Tujuhcahaya Radio',
            'slug' => 'tujuhcahaya-radio',
            'description' => 'Tujuhcahaya Radio is a dynamic, interactive streaming station designed for listeners who crave musical variety. Our carefully curated library bridges the gap between massive global chart-toppers and the very best of the local Indonesian music scene. Whether you are looking for modern pop anthems, nostalgic alternative rock, deep R&B cuts, energetic electronic dance music, or chill indie vibes, we have it all. Powered by a fully automated listener request system, you have the power to control what plays next. Explore our massive multi-genre catalog and shape the sound of the broadcast in real-time.',
            'website' => 'https://tujuhcahaya.com',
            'country' => 'Indonesia',
            'language' => 'Indonesian',
            'genre' => 'Top 40 / CHR',
            'category_id' => $categoryId,
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://stream.tujuhcahaya.com/listen/tujuhcahaya_radio/radio.mp3',
            'api_base_url' => 'https://stream.tujuhcahaya.com',
            'station_identifier' => 'tujuhcahaya_radio',
            'mount_name' => '/radio.mp3 (192kbps MP3)',
            'codec' => 'mp3',
            'bitrate' => 192,
            'logo_url' => $logoPath,
            'banner_url' => $bannerPath,
            'primary_color' => '#7c3aed',
            'secondary_color' => '#3b82f6',
            'supports_metadata' => true,
            'supports_history' => true,
            'supports_listeners' => true,
            'supports_artwork' => true,
            'supports_requests' => true,
            'health_status' => 'healthy',
            'seo_title' => null,
            'seo_description' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 5. Link station to genre taxonomy (pivot)
        DB::table('radio_station_taxonomy')->insertOrIgnore([
            'station_id' => $stationId,
            'taxonomy_id' => $genreId,
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $station = DB::table('radio_stations')->where('slug', 'tujuhcahaya-radio')->first();

        if ($station) {
            // Delete image files
            $disk = Storage::disk('public');
            foreach ([$station->logo_url, $station->banner_url] as $url) {
                if (! $url) {
                    continue;
                }
                $relPath = $this->extractStoragePath($url);
                if ($relPath && $disk->exists($relPath)) {
                    $disk->delete($relPath);
                }
            }

            DB::table('radio_station_taxonomy')->where('station_id', $station->id)->delete();
            DB::table('radio_stations')->where('id', $station->id)->delete();
        }
    }

    /**
     * Find an existing taxonomy or create a new one.
     */
    private function findOrCreateTaxonomy(string $type, string $name, string $slug, ?string $description = null): int
    {
        $existing = DB::table('radio_taxonomies')
            ->where('type', $type)
            ->where('slug', $slug)
            ->first();

        if ($existing) {
            return $existing->id;
        }

        return DB::table('radio_taxonomies')->insertGetId([
            'type' => $type,
            'name' => $name,
            'slug' => $slug,
            'description' => $description,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Copy a seed asset into the public storage disk.
     */
    private function copyAsset($disk, string $filename, string $dir): string
    {
        $source = self::ASSETS_DIR.'/'.$filename;

        if (! file_exists($source)) {
            throw new RuntimeException("Seed asset not found: {$source}");
        }

        $disk->put($dir.'/'.$filename, file_get_contents($source), 'public');

        return $disk->url($dir.'/'.$filename);
    }

    /**
     * Extract the relative storage path from a full storage URL.
     */
    private function extractStoragePath(string $url): ?string
    {
        if (preg_match('#/storage/(.+)$#', $url, $matches)) {
            return $matches[1];
        }

        return null;
    }
};
