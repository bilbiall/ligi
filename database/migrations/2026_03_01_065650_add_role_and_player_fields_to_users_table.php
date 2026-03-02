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
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('player')->after('password');
            $table->string('position')->nullable()->after('role');
            $table->unsignedTinyInteger('jersey_number')->nullable()->unique()->after('position');
            $table->date('date_of_birth')->nullable()->after('jersey_number');
            $table->unsignedSmallInteger('height')->nullable()->after('date_of_birth');
            $table->string('foot')->nullable()->after('height');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['jersey_number']);
            $table->dropColumn(['role', 'position', 'jersey_number', 'date_of_birth', 'height', 'foot']);
        });
    }
};
