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
        Schema::create('xpet_items', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('item_key', 100)->nullable();
            $table->string('type', 30); // accessory, emote, skin
            $table->string('rarity', 30)->default('common'); // common, uncommon, rare, epic, legendary, special
            $table->unsignedInteger('price_coins')->default(0);
            $table->unsignedInteger('min_streak_required')->default(0);
            $table->integer('stock')->default(-1); // -1 = infinite
            $table->boolean('is_custom')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('drop_weight')->default(100);
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['type', 'is_active']);
            $table->index('rarity');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('xpet_items');
    }
};
