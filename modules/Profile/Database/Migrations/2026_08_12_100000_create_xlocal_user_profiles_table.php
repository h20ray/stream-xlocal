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
        Schema::create('xlocal_user_profiles', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();
            $table->string('username', 30)->unique();
            $table->string('avatar_path')->nullable();
            $table->string('banner_path')->nullable();
            $table->string('bio', 500)->nullable();
            $table->string('location', 120)->nullable();
            $table->string('website', 255)->nullable();
            $table->string('visibility', 20)->default('private')->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('xlocal_user_profiles');
    }
};
