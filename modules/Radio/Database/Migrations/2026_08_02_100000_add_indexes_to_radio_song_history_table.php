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
        Schema::table('radio_song_history', function (Blueprint $table) {
            $table->index(['content_type', 'played_at'], 'idx_song_history_type_played');
            $table->index(['station_id', 'content_type', 'played_at'], 'idx_song_history_st_type_played');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('radio_song_history', function (Blueprint $table) {
            $table->dropIndex('idx_song_history_st_type_played');
            $table->dropIndex('idx_song_history_type_played');
        });
    }
};
