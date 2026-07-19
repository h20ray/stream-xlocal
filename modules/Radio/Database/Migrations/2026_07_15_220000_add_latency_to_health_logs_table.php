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
        Schema::table('radio_station_health_logs', function (Blueprint $table) {
            $table->integer('latency_ms')->nullable();
            $table->integer('response_code')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('radio_station_health_logs', function (Blueprint $table) {
            $table->dropColumn(['latency_ms', 'response_code']);
        });
    }
};
