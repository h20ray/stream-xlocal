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
        Schema::create('news_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('station_id')
                ->constrained('radio_stations')
                ->cascadeOnDelete();
            $table->foreignId('author_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('byline')->nullable();
            $table->string('title');
            $table->string('slug');
            $table->text('excerpt')->nullable();
            $table->longText('body');
            $table->string('status', 20)->default('draft');
            $table->boolean('is_featured')->default(false);
            $table->string('featured_image_url', 2048)->nullable();
            $table->timestamp('published_at')->nullable();
            $table->unsignedBigInteger('legacy_wp_id')->nullable();
            $table->string('legacy_url', 2048)->nullable();
            $table->timestamps();

            $table->unique(['station_id', 'slug']);
            $table->unique(['station_id', 'legacy_wp_id']);
            $table->index(['station_id', 'status', 'published_at']);
            $table->index(['station_id', 'is_featured', 'published_at']);
        });

        Schema::create('news_category_post', function (Blueprint $table) {
            $table->foreignId('category_id')
                ->constrained('news_categories')
                ->cascadeOnDelete();
            $table->foreignId('post_id')
                ->constrained('news_posts')
                ->cascadeOnDelete();

            $table->primary(['category_id', 'post_id']);
            $table->index('post_id');
        });

        Schema::create('news_post_tag', function (Blueprint $table) {
            $table->foreignId('post_id')
                ->constrained('news_posts')
                ->cascadeOnDelete();
            $table->foreignId('tag_id')
                ->constrained('news_tags')
                ->cascadeOnDelete();

            $table->primary(['post_id', 'tag_id']);
            $table->index('tag_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('news_post_tag');
        Schema::dropIfExists('news_category_post');
        Schema::dropIfExists('news_posts');
    }
};
