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
        Schema::table('matches', function (Blueprint $table) {
            $table->dropColumn(['goals_for', 'goals_against']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('matches', function (Blueprint $table) {
            $table->unsignedTinyInteger('goals_for')->nullable()->after('location');
            $table->unsignedTinyInteger('goals_against')->nullable()->after('goals_for');
        });
    }
};
