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
        Schema::create('xlocal_reward_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 40)->index(); // listening_reward, streak_bonus, level_up, admin_adjustment
            $table->integer('amount');
            $table->string('currency', 20)->index(); // points, xp
            $table->string('source', 50)->default('listening_session');
            $table->string('reference_id', 191)->index();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['user_id', 'reference_id', 'currency'], 'xlocal_reward_events_idempotency_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('xlocal_reward_events');
    }
};
