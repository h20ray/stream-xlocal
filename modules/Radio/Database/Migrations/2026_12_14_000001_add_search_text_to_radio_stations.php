<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Services\StationSearchService;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('radio_stations', function (Blueprint $table) {
            $table->text('search_text')->nullable()->after('description');
        });

        RadioStation::withTrashed()
            ->with('network')
            ->chunkById(200, function ($stations): void {
                foreach ($stations as $station) {
                    DB::table('radio_stations')
                        ->where('id', $station->id)
                        ->update([
                            'search_text' => StationSearchService::buildSearchText($station),
                        ]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('radio_stations', function (Blueprint $table) {
            $table->dropColumn('search_text');
        });
    }
};
