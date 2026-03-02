<?php

namespace Database\Seeders;

use App\Models\MatchEvent;
use App\Models\TeamMatch;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MatchTimelineSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $scorelines = [
            [3, 1], [1, 0], [2, 1], [0, 0], [2, 0], [1, 1], [3, 2], [0, 1],
        ];

        $matches = TeamMatch::query()->orderBy('match_date')->get();

        foreach ($matches as $index => $match) {
            $players = DB::table('match_player')
                ->where('team_match_id', $match->id)
                ->orderByDesc('is_starter')
                ->orderBy('id')
                ->get();

            if ($players->count() === 0) {
                DB::table('match_events')->where('team_match_id', $match->id)->delete();
                continue;
            }

            [$ourScore, $opponentScore] = $scorelines[$index % count($scorelines)];

            DB::table('match_player')
                ->where('team_match_id', $match->id)
                ->update([
                    'goals' => 0,
                    'assists' => 0,
                    'yellow_cards' => 0,
                    'red_cards' => 0,
                ]);

            $scorerIds = [];

            for ($goal = 0; $goal < $ourScore; $goal++) {
                $scorer = $players[$goal % $players->count()];
                $scorerIds[] = $scorer->user_id;

                DB::table('match_player')
                    ->where('team_match_id', $match->id)
                    ->where('user_id', $scorer->user_id)
                    ->increment('goals', 1);

                if ($players->count() > 1) {
                    $assist = $players[($goal + 1) % $players->count()];
                    DB::table('match_player')
                        ->where('team_match_id', $match->id)
                        ->where('user_id', $assist->user_id)
                        ->increment('assists', 1);
                }
            }

            DB::table('match_events')->where('team_match_id', $match->id)->delete();

            $events = [];
            $ourMinutes = [12, 24, 38, 56, 71, 84];
            $oppMinutes = [18, 41, 63, 79, 88];

            for ($goal = 0; $goal < $ourScore; $goal++) {
                $events[] = [
                    'team_match_id' => $match->id,
                    'team_side' => MatchEvent::TEAM_OUR,
                    'event_type' => ($goal % 4 === 3) ? MatchEvent::TYPE_PENALTY : MatchEvent::TYPE_GOAL,
                    'minute' => $ourMinutes[$goal % count($ourMinutes)],
                    'user_id' => $scorerIds[$goal] ?? $players[0]->user_id,
                    'player_name' => null,
                    'details' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            for ($goal = 0; $goal < $opponentScore; $goal++) {
                $events[] = [
                    'team_match_id' => $match->id,
                    'team_side' => MatchEvent::TEAM_OPPONENT,
                    'event_type' => ($goal % 3 === 2) ? MatchEvent::TYPE_PENALTY : MatchEvent::TYPE_GOAL,
                    'minute' => $oppMinutes[$goal % count($oppMinutes)],
                    'user_id' => null,
                    'player_name' => 'Opponent Player '.($goal + 1),
                    'details' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            $ourFoulPlayer = $players[0]->user_id;
            $events[] = [
                'team_match_id' => $match->id,
                'team_side' => MatchEvent::TEAM_OUR,
                'event_type' => MatchEvent::TYPE_FOUL,
                'minute' => 33,
                'user_id' => $ourFoulPlayer,
                'player_name' => null,
                'details' => 'Late challenge in midfield',
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $events[] = [
                'team_match_id' => $match->id,
                'team_side' => MatchEvent::TEAM_OPPONENT,
                'event_type' => MatchEvent::TYPE_FOUL,
                'minute' => 52,
                'user_id' => null,
                'player_name' => 'Opponent Midfielder',
                'details' => 'Stopped a counter attack',
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if ($match->id % 2 === 0) {
                DB::table('match_player')
                    ->where('team_match_id', $match->id)
                    ->where('user_id', $ourFoulPlayer)
                    ->increment('yellow_cards', 1);

                $events[] = [
                    'team_match_id' => $match->id,
                    'team_side' => MatchEvent::TEAM_OUR,
                    'event_type' => MatchEvent::TYPE_YELLOW_CARD,
                    'minute' => 34,
                    'user_id' => $ourFoulPlayer,
                    'player_name' => null,
                    'details' => 'Booked for the challenge',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            if ($match->id % 3 === 0) {
                $events[] = [
                    'team_match_id' => $match->id,
                    'team_side' => MatchEvent::TEAM_OPPONENT,
                    'event_type' => MatchEvent::TYPE_YELLOW_CARD,
                    'minute' => 67,
                    'user_id' => null,
                    'player_name' => 'Opponent Defender',
                    'details' => 'Booked for shirt pull',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            DB::table('match_events')->insert($events);
        }
    }
}
