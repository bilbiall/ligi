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
        Schema::table('team_selections', function (Blueprint $table) {
            $table->decimal('pitch_x', 5, 2)->nullable()->after('position_override');
            $table->decimal('pitch_y', 5, 2)->nullable()->after('pitch_x');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('team_selections', function (Blueprint $table) {
            $table->dropColumn(['pitch_x', 'pitch_y']);
        });
    }
};
