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
        Schema::create('route_aliases', function (Blueprint $table) {
            $table->id();
            $table->string('alias')->unique();
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->timestamps();

            $table->index(['model_type', 'model_id']);
        });

        Schema::create('radio_station_promotions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('station_id')
                ->constrained('radio_stations')
                ->cascadeOnDelete();
            $table->string('type'); // featured, premium, sponsored, verified, official, community, editors_pick
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->integer('priority')->default(0);
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['station_id', 'type']);
        });

        Schema::create('radio_station_user', function (Blueprint $table) {
            $table->foreignId('station_id')
                ->constrained('radio_stations')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->string('role')->default('viewer');
            $table->timestamps();

            $table->primary(['station_id', 'user_id']);
        });

        Schema::create('radio_station_follows', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->foreignId('station_id')
                ->constrained('radio_stations')
                ->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['user_id', 'station_id']);
        });

        Schema::create('radio_station_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('station_id')
                ->constrained('radio_stations')
                ->cascadeOnDelete();
            $table->string('image_url');
            $table->string('caption')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('radio_stations', function (Blueprint $table) {
            $table->string('cover_url')->nullable()->after('banner_url');
            $table->string('primary_color')->nullable();
            $table->string('secondary_color')->nullable();
            $table->string('accent_color')->nullable();
            $table->string('custom_slug')->nullable()->unique();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->date('broadcast_since')->nullable();
            $table->json('social_links')->nullable();

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('radio_stations', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn([
                'cover_url',
                'primary_color',
                'secondary_color',
                'accent_color',
                'custom_slug',
                'user_id',
                'broadcast_since',
                'social_links',
            ]);
        });

        Schema::dropIfExists('radio_station_images');
        Schema::dropIfExists('radio_station_follows');
        Schema::dropIfExists('radio_station_user');
        Schema::dropIfExists('radio_station_promotions');
        Schema::dropIfExists('route_aliases');
    }
};
