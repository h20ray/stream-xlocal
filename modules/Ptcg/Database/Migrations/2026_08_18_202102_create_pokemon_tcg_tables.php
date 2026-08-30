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
        if (! Schema::hasTable('user_pack_stats')) {
            Schema::create('user_pack_stats', function (Blueprint $table) {
                $table->foreignId('user_id')->primary()->constrained('users')->onDelete('cascade');
                $table->unsignedBigInteger('packs_opened_count')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('expansions')) {
            Schema::create('expansions', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->string('name');
                $table->date('release_date')->nullable();
                $table->unsignedInteger('total_cards')->default(0);
                $table->string('cards_url')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('packs')) {
            Schema::create('packs', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->string('expansion_id');
                $table->string('name');
                $table->string('image')->nullable();
                $table->string('image_png')->nullable();
                $table->timestamps();

                $table->foreign('expansion_id')->references('id')->on('expansions')->onDelete('cascade');
            });
        }

        if (! Schema::hasTable('cards')) {
            Schema::create('cards', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->string('name');
                $table->string('set_code')->index();
                $table->string('set_name');
                $table->string('pack')->nullable()->index();
                $table->date('release_date')->nullable();
                $table->string('type')->default('Pokémon')->index();
                $table->string('subtype')->nullable()->index();
                $table->string('stage')->nullable();
                $table->string('evolves_from')->nullable();
                $table->string('rarity')->nullable()->index();
                $table->unsignedInteger('pack_points')->nullable();
                $table->boolean('ex')->default(false);
                $table->boolean('mega')->default(false);
                $table->boolean('shiny')->default(false);
                $table->json('special_tags')->nullable();
                $table->string('art_style')->nullable();
                $table->unsignedInteger('health')->nullable();
                $table->unsignedInteger('retreat')->nullable();
                $table->string('weakness')->nullable();
                $table->json('ability')->nullable();
                $table->json('attacks')->nullable();
                $table->text('card_text')->nullable();
                $table->text('flavour_text')->nullable();
                $table->string('artist')->nullable();
                $table->unsignedInteger('deck_builder_nr')->nullable();
                $table->string('image')->nullable();
                $table->string('image_png')->nullable();
                $table->json('alternate_versions')->nullable();
                $table->timestamps();

                $table->foreign('set_code')->references('id')->on('expansions')->onDelete('cascade');
            });
        }

        if (! Schema::hasTable('user_cards')) {
            Schema::create('user_cards', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
                $table->string('card_id');
                $table->unsignedInteger('quantity')->default(1);
                $table->timestamp('first_acquired_at')->useCurrent();
                $table->timestamps();

                $table->foreign('card_id')->references('id')->on('cards')->onDelete('cascade');
                $table->unique(['user_id', 'card_id']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_pack_stats');
        Schema::dropIfExists('user_cards');
        Schema::dropIfExists('cards');
        Schema::dropIfExists('packs');
        Schema::dropIfExists('expansions');
    }
};
