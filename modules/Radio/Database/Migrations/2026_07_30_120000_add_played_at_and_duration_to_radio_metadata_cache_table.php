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
        Schema::table('radio_metadata_cache', function (Blueprint $table) {
            if (! Schema::hasColumn('radio_metadata_cache', 'played_at')) {
                $table->unsignedBigInteger('played_at')->nullable()->after('history_json');
            }
            if (! Schema::hasColumn('radio_metadata_cache', 'duration')) {
                $table->unsignedInteger('duration')->nullable()->after('played_at');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('radio_metadata_cache', function (Blueprint $table) {
            if (Schema::hasColumn('radio_metadata_cache', 'duration')) {
                $table->dropColumn('duration');
            }
            if (Schema::hasColumn('radio_metadata_cache', 'played_at')) {
                $table->dropColumn('played_at');
            }
        });
    }
};
