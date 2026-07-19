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
        Schema::create('radio_taxonomies', function (Blueprint $table) {
            $table->id();
            $table->string('type'); // category, genre, country, language, tag
            $table->string('name');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['type', 'slug']);
        });

        Schema::create('radio_stations', function (Blueprint $table) {
            $table->id();
            $table->string('provider')->default('azuracast');
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('website')->nullable();
            $table->string('country')->nullable();
            $table->string('language')->nullable();
            $table->string('genre')->nullable();
            $table->json('tags')->nullable();
            $table->foreignId('category_id')
                ->nullable()
                ->constrained('radio_taxonomies')
                ->nullOnDelete();

            $table->string('status')->default('draft'); // draft, published
            $table->string('visibility')->default('public'); // public, private

            $table->string('stream_url');
            $table->string('api_base_url')->nullable();
            $table->string('station_identifier')->nullable();
            $table->string('mount_name')->nullable();
            $table->string('codec')->nullable();
            $table->integer('bitrate')->nullable();

            $table->string('logo_url')->nullable();
            $table->string('banner_url')->nullable();

            $table->boolean('supports_metadata')->default(true);
            $table->boolean('supports_history')->default(true);
            $table->boolean('supports_listeners')->default(true);
            $table->boolean('supports_artwork')->default(true);
            $table->boolean('supports_requests')->default(false);

            $table->string('health_status')->default('healthy'); // healthy, warning, offline
            $table->timestamp('last_health_check')->nullable();
            $table->timestamp('last_metadata_sync')->nullable();

            $table->string('seo_title')->nullable();
            $table->text('seo_description')->nullable();
            $table->json('settings_json')->nullable();

            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('radio_station_taxonomy', function (Blueprint $table) {
            $table->foreignId('station_id')
                ->constrained('radio_stations')
                ->cascadeOnDelete();
            $table->foreignId('taxonomy_id')
                ->constrained('radio_taxonomies')
                ->cascadeOnDelete();

            $table->primary(['station_id', 'taxonomy_id']);
        });

        Schema::create('radio_station_health_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('station_id')
                ->constrained('radio_stations')
                ->cascadeOnDelete();
            $table->string('status'); // healthy, warning, offline
            $table->boolean('is_stream_up')->default(true);
            $table->boolean('is_api_up')->default(true);
            $table->integer('health_score')->default(100);
            $table->text('message')->nullable();
            $table->timestamp('checked_at');
        });

        Schema::create('radio_metadata_cache', function (Blueprint $table) {
            $table->foreignId('station_id')
                ->primary()
                ->constrained('radio_stations')
                ->cascadeOnDelete();
            $table->string('title')->nullable();
            $table->string('artist')->nullable();
            $table->integer('listeners')->default(0);
            $table->string('artwork_url')->nullable();
            $table->json('history_json')->nullable();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('radio_metadata_cache');
        Schema::dropIfExists('radio_station_health_logs');
        Schema::dropIfExists('radio_station_taxonomy');
        Schema::dropIfExists('radio_stations');
        Schema::dropIfExists('radio_taxonomies');
    }
};
