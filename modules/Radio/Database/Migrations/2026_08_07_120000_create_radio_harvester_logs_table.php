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
        if (! Schema::hasTable('radio_harvester_logs')) {
            Schema::create('radio_harvester_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('station_id')
                    ->nullable()
                    ->constrained('radio_stations')
                    ->cascadeOnDelete();
                $table->string('status', 32)->default('success'); // success, skipped, failed
                $table->string('message')->nullable();
                $table->string('title')->nullable();
                $table->string('artist')->nullable();
                $table->integer('listeners')->default(0);
                $table->integer('response_ms')->nullable();
                $table->timestamps();

                $table->index(['station_id', 'created_at']);
                $table->index(['status', 'created_at']);
                $table->index('created_at');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('radio_harvester_logs');
    }
};
