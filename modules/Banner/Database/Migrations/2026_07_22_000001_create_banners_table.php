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
        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->string('title');                              // Admin-only label
            $table->string('image_url');                         // Stored image path
            $table->string('alt_text')->nullable();              // Accessibility alt text
            $table->string('link_url')->nullable();              // Click-through destination
            $table->string('link_target')->default('_self');     // '_self' or '_blank'
            $table->json('placement')->default('["home"]');      // Which pages show this banner
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamp('starts_at')->nullable();          // Scheduled start
            $table->timestamp('ends_at')->nullable();            // Expiry
            $table->unsignedBigInteger('click_count')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
            $table->index(['ends_at']);
        });

        Schema::create('banner_click_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('banner_id')
                ->constrained('banners')
                ->cascadeOnDelete();
            $table->string('page', 50);                // 'home' | 'discover'
            $table->string('ip', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->string('referer')->nullable();
            $table->timestamp('clicked_at');

            $table->index(['banner_id', 'clicked_at']);
            $table->index(['page', 'clicked_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('banner_click_logs');
        Schema::dropIfExists('banners');
    }
};
