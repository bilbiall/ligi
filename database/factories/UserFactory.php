<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $position = fake()->randomElement(User::POSITIONS);

        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => User::ROLE_PLAYER,
            'position' => $position,
            'playable_positions' => [$position],
            'jersey_number' => fake()->unique()->numberBetween(1, 99),
            'date_of_birth' => fake()->dateTimeBetween('-35 years', '-16 years')->format('Y-m-d'),
            'height' => fake()->numberBetween(160, 205),
            'foot' => fake()->randomElement(['left', 'right', 'both']),
            'remember_token' => Str::random(10),
        ];
    }

    public function coach(): static
    {
        return $this->state(fn () => [
            'role' => User::ROLE_COACH,
            'position' => null,
            'playable_positions' => null,
            'jersey_number' => null,
        ]);
    }

    public function withCaptainResponsibility(): static
    {
        return $this->state(fn () => [
            'role' => User::ROLE_PLAYER,
            'leadership_role' => User::LEADERSHIP_CAPTAIN,
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
