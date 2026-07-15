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
        Schema::create('radio_song_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('station_id')
                ->constrained('radio_stations')
                ->cascadeOnDelete();
            $table->string('title');
            $table->string('artist');
            $table->string('album')->nullable();
            $table->integer('listeners_count')->default(0);
            $table->string('artwork_url')->nullable();
            $table->timestamp('played_at');
            $table->timestamps();

            $table->index(['station_id', 'played_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('radio_song_history');
    }
};
