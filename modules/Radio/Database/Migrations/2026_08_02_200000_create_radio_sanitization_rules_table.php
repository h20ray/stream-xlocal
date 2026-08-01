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
        Schema::create('radio_sanitization_rules', function (Blueprint $table) {
            $table->id();
            $table->string('rule_type')->index(); // artist_variant, track_variant, noise_pattern, preserve_acronym
            $table->string('pattern_from')->index();
            $table->string('replacement_to')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->string('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('radio_sanitization_rules');
    }
};
