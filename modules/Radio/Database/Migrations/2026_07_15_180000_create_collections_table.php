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
        Schema::create('radio_collections', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->json('rules_json')->nullable(); // For dynamic querying rules if needed
            $table->timestamps();
        });

        Schema::create('radio_collection_station', function (Blueprint $table) {
            $table->foreignId('collection_id')
                ->constrained('radio_collections')
                ->cascadeOnDelete();
            $table->foreignId('station_id')
                ->constrained('radio_stations')
                ->cascadeOnDelete();

            $table->primary(['collection_id', 'station_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('radio_collection_station');
        Schema::dropIfExists('radio_collections');
    }
};
