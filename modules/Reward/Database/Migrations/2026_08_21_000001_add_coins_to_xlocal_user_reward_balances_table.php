<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the spendable `coins` currency and daily-claim anchor to the user
     * reward balance. Coins power the bridged ptcg engine (TrainerWallet);
     * points/xp remain the listening-reward currencies.
     */
    public function up(): void
    {
        Schema::table('xlocal_user_reward_balances', function (Blueprint $table) {
            $table->unsignedBigInteger('coins')->default(0)->after('level');
            $table->timestamp('last_daily_claim_at')->nullable()->after('coins');
            $table->index('last_daily_claim_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('xlocal_user_reward_balances', function (Blueprint $table) {
            $table->dropIndex(['last_daily_claim_at']);
            $table->dropColumn(['last_daily_claim_at', 'coins']);
        });
    }
};
