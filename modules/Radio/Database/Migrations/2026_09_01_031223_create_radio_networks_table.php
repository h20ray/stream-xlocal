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
        Schema::create('radio_networks', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('website')->nullable();
            $table->string('logo_url')->nullable();
            $table->timestamps();
        });

        Schema::table('radio_stations', function (Blueprint $table) {
            $table->foreignId('network_id')
                ->nullable()
                ->after('category_id')
                ->constrained('radio_networks')
                ->nullOnDelete();
            $table->boolean('is_network_parent')->default(false)->after('network_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('radio_stations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('network_id');
            $table->dropColumn('is_network_parent');
        });

        Schema::dropIfExists('radio_networks');
    }
};
