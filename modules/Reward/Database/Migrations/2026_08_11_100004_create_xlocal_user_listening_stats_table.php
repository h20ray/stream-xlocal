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
        Schema::create('xlocal_user_listening_stats', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('total_seconds')->default(0);
            $table->unsignedBigInteger('total_eligible_seconds')->default(0);
            $table->unsignedBigInteger('total_sessions')->default(0);
            $table->unsignedInteger('unique_stations_count')->default(0);
            $table->unsignedInteger('current_streak_days')->default(0);
            $table->date('last_qualifying_date')->nullable();
            $table->timestamp('last_listened_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('xlocal_user_listening_stats');
    }
};
