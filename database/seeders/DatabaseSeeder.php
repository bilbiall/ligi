<?php

namespace Database\Seeders;

use App\Models\TeamMatch;
use App\Models\TeamSelection;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $coach = User::factory()->coach()->create([
            'name' => 'Head Coach',
            'email' => 'coach@ligi.test',
            'password' => 'password',
            'date_of_birth' => '1985-04-12',
            'height' => 182,
            'foot' => 'right',
        ]);

        $captain = User::factory()->withCaptainResponsibility()->create([
            'name' => 'Team Captain',
            'email' => 'captain@ligi.test',
            'password' => 'password',
            'position' => 'CM',
            'playable_positions' => ['CM', 'RCM', 'LCM'],
            'jersey_number' => 20,
            'date_of_birth' => '1992-09-21',
            'height' => 178,
            'foot' => 'both',
        ]);

        $squadBlueprint = [
            ['name' => 'Amani Keeper', 'position' => 'GK', 'playable' => ['GK'], 'jersey' => 1, 'starter' => true],
            ['name' => 'Brian Leftback', 'position' => 'LB', 'playable' => ['LB', 'LWB'], 'jersey' => 3, 'starter' => true],
            ['name' => 'Chris Centerback', 'position' => 'CB', 'playable' => ['LCB', 'CB', 'RCB'], 'jersey' => 4, 'starter' => true],
            ['name' => 'David Rock', 'position' => 'RCB', 'playable' => ['CB', 'RCB'], 'jersey' => 5, 'starter' => true],
            ['name' => 'Ethan Rightback', 'position' => 'RB', 'playable' => ['RB', 'RWB'], 'jersey' => 2, 'starter' => true],
            ['name' => 'Felix Mid', 'position' => 'CDM', 'playable' => ['LDM', 'CDM', 'RDM', 'CM'], 'jersey' => 6, 'starter' => true],
            ['name' => 'Gideon Playmaker', 'position' => 'CAM', 'playable' => ['CAM', 'LAM', 'RAM', 'CM'], 'jersey' => 10, 'starter' => true],
            ['name' => 'Hassan Wing', 'position' => 'LW', 'playable' => ['LW', 'LM', 'LF'], 'jersey' => 11, 'starter' => true],
            ['name' => 'Ian Wing', 'position' => 'RW', 'playable' => ['RW', 'RM', 'RF'], 'jersey' => 7, 'starter' => true],
            ['name' => 'Juma Striker', 'position' => 'ST', 'playable' => ['ST', 'CF'], 'jersey' => 9, 'starter' => true],
            ['name' => 'Kevin Forward', 'position' => 'CF', 'playable' => ['CF', 'ST', 'LF', 'RF'], 'jersey' => 8, 'starter' => true],
            ['name' => 'Liam Bench GK', 'position' => 'GK', 'playable' => ['GK'], 'jersey' => 12, 'starter' => false],
            ['name' => 'Moses Bench Def', 'position' => 'LCB', 'playable' => ['LCB', 'CB', 'LB'], 'jersey' => 13, 'starter' => false],
            ['name' => 'Noah Bench Mid', 'position' => 'CM', 'playable' => ['CM', 'LCM', 'RCM', 'CDM'], 'jersey' => 14, 'starter' => false],
            ['name' => 'Oscar Bench Mid', 'position' => 'RM', 'playable' => ['RM', 'RW', 'RCM'], 'jersey' => 15, 'starter' => false],
            ['name' => 'Peter Bench Wing', 'position' => 'RW', 'playable' => ['RW', 'LW', 'RF'], 'jersey' => 16, 'starter' => false],
            ['name' => 'Quinn Bench Striker', 'position' => 'ST', 'playable' => ['ST', 'CF', 'RF'], 'jersey' => 17, 'starter' => false],
            ['name' => 'Rayan Utility', 'position' => 'LM', 'playable' => ['LM', 'CM', 'LWB', 'LW'], 'jersey' => 18, 'starter' => false],
        ];

        $players = collect($squadBlueprint)->map(function (array $row, int $index) {
            return User::factory()->create([
                'name' => $row['name'],
                'email' => 'player'.($index + 1).'@hubfc.test',
                'role' => User::ROLE_PLAYER,
                'position' => $row['position'],
                'playable_positions' => $row['playable'],
                'jersey_number' => $row['jersey'],
                'date_of_birth' => fake()->dateTimeBetween('-17 years', '-10 years')->format('Y-m-d'),
                'height' => fake()->numberBetween(130, 175),
                'foot' => fake()->randomElement(['left', 'right', 'both']),
                'password' => 'password',
            ]);
        });

        TeamSelection::query()->delete();
        foreach ($squadBlueprint as $index => $row) {
            TeamSelection::create([
                'user_id' => $players[$index]->id,
                'squad_role' => $row['starter'] ? TeamSelection::ROLE_STARTER : TeamSelection::ROLE_BENCH,
                'position_override' => $row['position'],
                'sort_order' => $row['starter'] ? $index + 1 : ($index - 10),
            ]);
        }

        $pastMatches = TeamMatch::factory(6)
            ->completed()
            ->state(fn () => ['match_date' => fake()->dateTimeBetween('-5 months', '-2 days')])
            ->create();

        TeamMatch::factory(5)
            ->state(fn () => ['match_date' => fake()->dateTimeBetween('+2 days', '+2 months')])
            ->create();

        $pastMatches->each(function (TeamMatch $teamMatch) use ($players): void {
            $selectedPlayers = $players->shuffle()->take(rand(14, 18));

            foreach ($selectedPlayers as $index => $player) {
                $teamMatch->players()->attach($player->id, [
                    'goals' => rand(0, 2),
                    'assists' => rand(0, 2),
                    'minutes_played' => rand(10, 90),
                    'clean_sheet' => $teamMatch->goals_against === 0,
                    'is_starter' => $index < 11,
                ]);
            }
        });

        User::factory()->create([
            'name' => 'Test Player',
            'email' => 'test@example.com',
            'password' => 'password',
        ]);
    }
}
