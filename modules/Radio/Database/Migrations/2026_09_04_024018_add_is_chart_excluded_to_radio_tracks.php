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
        Schema::table('radio_tracks', function (Blueprint $table) {
            $table->boolean('is_chart_excluded')->default(false)->after('play_count')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('radio_tracks', function (Blueprint $table) {
            $table->dropIndex(['is_chart_excluded']);
            $table->dropColumn('is_chart_excluded');
        });
    }
};
