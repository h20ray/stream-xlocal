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
        Schema::create('radio_station_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('station_id')
                ->constrained('radio_stations')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->integer('version');
            $table->string('name');
            $table->json('settings_json');
            $table->string('stream_url');
            $table->string('api_base_url')->nullable();
            $table->string('station_identifier')->nullable();
            $table->timestamp('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('radio_station_revisions');
    }
};
