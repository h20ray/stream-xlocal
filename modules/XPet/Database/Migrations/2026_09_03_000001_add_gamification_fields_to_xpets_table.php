<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('xpets', function (Blueprint $table) {
            $table->unsignedTinyInteger('mood')->default(80)->after('longest_streak');
            $table->unsignedTinyInteger('interaction_count_today')->default(0)->after('mood');
            $table->boolean('has_hatched')->default(false)->after('interaction_count_today');
            $table->json('gacha_pity')->nullable()->after('gacha_duplicates');
            $table->json('pending_evolution')->nullable()->after('gacha_pity');
        });

        // Backfill existing companions so returning listeners are not forced through egg onboarding.
        DB::table('xpets')->update(['has_hatched' => true]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('xpets', function (Blueprint $table) {
            $table->dropColumn([
                'mood',
                'interaction_count_today',
                'has_hatched',
                'gacha_pity',
                'pending_evolution',
            ]);
        });
    }
};
