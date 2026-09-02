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
        Schema::create('xpets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('pet_name', 50)->default('xPet');
            $table->string('custom_bubble', 100)->nullable();
            $table->string('stage', 30)->default('cat');
            $table->unsignedInteger('level')->default(1);
            $table->unsignedInteger('total_exp')->default(0);
            $table->unsignedInteger('current_streak')->default(0);
            $table->unsignedInteger('longest_streak')->default(0);
            $table->string('special_title', 100)->nullable();
            $table->json('outfits')->nullable();
            $table->json('unlocked_skins')->nullable();
            $table->json('unlocked_accessories')->nullable();
            $table->json('unlocked_emotes')->nullable();
            $table->json('gacha_duplicates')->nullable();
            $table->boolean('is_hidden_from_garden')->default(false);
            $table->date('last_listening_date')->nullable();
            $table->timestamp('last_interaction_at')->nullable();
            $table->timestamps();

            $table->index(['current_streak', 'total_exp']);
            $table->index('stage');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('xpets');
    }
};
