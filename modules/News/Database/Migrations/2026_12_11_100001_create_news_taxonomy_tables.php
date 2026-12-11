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
        Schema::create('news_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('station_id')
                ->constrained('radio_stations')
                ->cascadeOnDelete();
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('news_categories')
                ->nullOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->integer('sort')->default(0);
            $table->timestamps();

            $table->unique(['station_id', 'slug']);
        });

        Schema::create('news_tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('station_id')
                ->constrained('radio_stations')
                ->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->timestamps();

            $table->unique(['station_id', 'slug']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('news_tags');
        Schema::dropIfExists('news_categories');
    }
};
