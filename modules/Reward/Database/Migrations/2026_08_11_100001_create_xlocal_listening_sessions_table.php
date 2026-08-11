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
        Schema::create('xlocal_listening_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('station_id')->constrained('radio_stations')->cascadeOnDelete();
            $table->string('status', 20)->default('active')->index(); // active, paused, completed, expired, invalid
            $table->timestamp('started_at')->useCurrent();
            $table->timestamp('last_heartbeat_at')->useCurrent()->index();
            $table->timestamp('ended_at')->nullable();
            $table->unsignedBigInteger('sequence_number')->default(0);
            $table->unsignedInteger('eligible_seconds')->default(0);
            $table->unsignedInteger('rewarded_seconds')->default(0);
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('xlocal_listening_sessions');
    }
};
