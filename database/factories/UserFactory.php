<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'login' => fake()->unique()->userName(),
            'name' => fake()->name(),
            'password' => 'password',
            'role' => User::ROLE_ADMIN,
        ];
    }

    public function analyst(): static
    {
        return $this->state(['role' => User::ROLE_ANALYST]);
    }
}
