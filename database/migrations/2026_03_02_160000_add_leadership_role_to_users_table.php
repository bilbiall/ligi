<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('leadership_role')->nullable()->after('role');
        });

        $legacyCaptains = DB::table('users')
            ->where('role', 'captain')
            ->get(['id', 'position', 'playable_positions']);

        foreach ($legacyCaptains as $captain) {
            $position = $captain->position ?: 'CM';

            $playablePositions = json_decode($captain->playable_positions ?? '[]', true);
            $playablePositions = is_array($playablePositions) ? $playablePositions : [];

            if (empty($playablePositions)) {
                $playablePositions = [$position];
            }

            DB::table('users')
                ->where('id', $captain->id)
                ->update([
                    'role' => User::ROLE_PLAYER,
                    'leadership_role' => 'captain',
                    'position' => $position,
                    'playable_positions' => json_encode(array_values(array_unique($playablePositions))),
                    'updated_at' => now(),
                ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('users')
            ->where('leadership_role', 'captain')
            ->where('role', User::ROLE_PLAYER)
            ->update([
                'role' => 'captain',
                'leadership_role' => null,
                'updated_at' => now(),
            ]);

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('leadership_role');
        });
    }
};
