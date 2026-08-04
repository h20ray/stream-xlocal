<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Index the harvester station-scope search path.
     *
     * The search endpoint filters by status='published' then orders by name
     * and LIMIT 8. Without a composite index the filter scans the table on
     * every keystroke of the StationTagInput search box.
     */
    public function up(): void
    {
        Schema::table('radio_stations', function (Blueprint $table) {
            $table->index(['status', 'name'], 'idx_stations_status_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('radio_stations', function (Blueprint $table) {
            $table->dropIndex('idx_stations_status_name');
        });
    }
};
