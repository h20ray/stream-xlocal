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
        Schema::create('radio_tracks', function (Blueprint $table) {
            $table->id();
            $table->string('canonical_title');
            $table->string('canonical_artist');
            $table->string('slug')->unique();
            $table->unsignedInteger('play_count')->default(0);
            $table->timestamps();

            $table->index(['canonical_artist', 'canonical_title']);
        });

        Schema::create('radio_track_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('track_id')
                ->constrained('radio_tracks')
                ->cascadeOnDelete();
            $table->string('variant_title');
            $table->string('variant_artist');
            $table->string('version_type')->default('original');
            $table->string('itunes_track_id')->nullable()->index();
            $table->string('artwork_url')->nullable();
            $table->unsignedInteger('play_count')->default(0);
            $table->timestamps();

            $table->index(['variant_artist', 'variant_title']);
        });

        Schema::table('radio_song_history', function (Blueprint $table) {
            $table->string('content_type')->default('song')->after('station_id');
            $table->foreignId('track_id')
                ->nullable()
                ->after('content_type')
                ->constrained('radio_tracks')
                ->nullOnDelete();
            $table->foreignId('track_variant_id')
                ->nullable()
                ->after('track_id')
                ->constrained('radio_track_variants')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('radio_song_history', function (Blueprint $table) {
            $table->dropForeign(['track_variant_id']);
            $table->dropForeign(['track_id']);
            $table->dropColumn(['track_variant_id', 'track_id', 'content_type']);
        });

        Schema::dropIfExists('radio_track_variants');
        Schema::dropIfExists('radio_tracks');
    }
};
