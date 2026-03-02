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
        Schema::create('match_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_match_id')->constrained('matches')->cascadeOnDelete();
            $table->enum('team_side', ['our', 'opponent']);
            $table->enum('event_type', ['goal', 'penalty', 'foul', 'yellow_card', 'red_card']);
            $table->unsignedTinyInteger('minute')->default(0);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('player_name')->nullable();
            $table->text('details')->nullable();
            $table->timestamps();

            $table->index(['team_match_id', 'minute']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('match_events');
    }
};
