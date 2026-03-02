<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $samples = ['4-3-3', '4-4-2', '3-5-2', '4-2-3-1'];

        $matchIds = DB::table('matches')
            ->whereNull('formation')
            ->orderBy('id')
            ->pluck('id')
            ->values();

        foreach ($matchIds as $index => $matchId) {
            DB::table('matches')
                ->where('id', $matchId)
                ->update([
                    'formation' => $samples[$index % count($samples)],
                    'updated_at' => now(),
                ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Intentionally left as no-op to avoid removing user-updated formations.
    }
};
