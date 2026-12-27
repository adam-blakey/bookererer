<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'username' => fake()->unique()->userName(),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'password',
            'logo' => '',
            'user_level' => User::ENSEMBLE,
            'is_ensemble' => 1,
        ];
    }

    public function keiron(): static
    {
        return $this->state(['name' => 'Keiron', 'user_level' => User::KEIRON, 'is_ensemble' => 0]);
    }

    public function administrator(): static
    {
        return $this->state(['name' => 'Administrator', 'user_level' => User::ADMINISTRATOR, 'is_ensemble' => 0]);
    }
}
