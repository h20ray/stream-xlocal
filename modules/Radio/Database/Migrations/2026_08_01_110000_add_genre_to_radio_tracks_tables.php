<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('radio_tracks') && ! Schema::hasColumn('radio_tracks', 'genre')) {
            Schema::table('radio_tracks', function (Blueprint $table) {
                $table->string('genre')->nullable()->after('slug');
            });
        }

        if (Schema::hasTable('radio_track_variants') && ! Schema::hasColumn('radio_track_variants', 'genre')) {
            Schema::table('radio_track_variants', function (Blueprint $table) {
                $table->string('genre')->nullable()->after('version_type');
            });
        }

        if (Schema::hasTable('radio_song_history') && ! Schema::hasColumn('radio_song_history', 'genre')) {
            Schema::table('radio_song_history', function (Blueprint $table) {
                $table->string('genre')->nullable()->after('album');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('radio_song_history') && Schema::hasColumn('radio_song_history', 'genre')) {
            Schema::table('radio_song_history', function (Blueprint $table) {
                $table->dropColumn('genre');
            });
        }

        if (Schema::hasTable('radio_track_variants') && Schema::hasColumn('radio_track_variants', 'genre')) {
            Schema::table('radio_track_variants', function (Blueprint $table) {
                $table->dropColumn('genre');
            });
        }

        if (Schema::hasTable('radio_tracks') && Schema::hasColumn('radio_tracks', 'genre')) {
            Schema::table('radio_tracks', function (Blueprint $table) {
                $table->dropColumn('genre');
            });
        }
    }
};
