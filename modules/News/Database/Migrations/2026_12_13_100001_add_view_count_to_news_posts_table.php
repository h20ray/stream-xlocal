<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Simple read counter per post, shown in the newsroom (post list and
     * dashboard). Incremented by NewsViewCounter on the public article page.
     */
    public function up(): void
    {
        Schema::table('news_posts', function (Blueprint $table) {
            $table->unsignedBigInteger('view_count')->default(0)->after('is_featured');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('news_posts', function (Blueprint $table) {
            $table->dropColumn('view_count');
        });
    }
};
