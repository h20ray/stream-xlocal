<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Index the timestamp the health log and analytics models prune on
 * (model:prune), so the batched "WHERE <timestamp> < ? LIMIT 1000" deletes
 * don't scan the table. The (station_id, recorded_at) composite can't serve
 * a date-only filter. radio_harvester_logs already indexes created_at.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('radio_station_health_logs', function (Blueprint $table) {
            $table->index('checked_at');
        });

        Schema::table('radio_station_analytics', function (Blueprint $table) {
            $table->index('recorded_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('radio_station_health_logs', function (Blueprint $table) {
            $table->dropIndex(['checked_at']);
        });

        Schema::table('radio_station_analytics', function (Blueprint $table) {
            $table->dropIndex(['recorded_at']);
        });
    }
};
