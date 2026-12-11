<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Adds the per-station newsroom role (owner, editor, author, contributor)
     * next to the existing station-manager role. NULL means "no newsroom
     * access"; it does not change what the existing `role` column grants.
     */
    public function up(): void
    {
        Schema::table('radio_station_user', function (Blueprint $table) {
            $table->string('newsroom_role', 20)->nullable()->after('role');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('radio_station_user', function (Blueprint $table) {
            $table->dropColumn('newsroom_role');
        });
    }
};
