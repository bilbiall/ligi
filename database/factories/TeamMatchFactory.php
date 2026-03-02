<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\TeamMatch>
 */
class TeamMatchFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'opponent' => fake()->randomElement([
                'City United',
                'Lakeside FC',
                'Highland Rovers',
                'Eastside Athletic',
                'Red Stars',
                'Blue Wolves',
            ]),
            'match_date' => fake()->dateTimeBetween('-3 months', '+2 months'),
            'location' => fake()->randomElement(['Home', 'Away', 'Central Stadium']),
            'goals_for' => null,
            'goals_against' => null,
            'notes' => fake()->optional()->sentence(),
        ];
    }

    public function completed(): static
    {
        return $this->state(fn () => [
            'goals_for' => fake()->numberBetween(0, 6),
            'goals_against' => fake()->numberBetween(0, 6),
        ]);
    }
}
