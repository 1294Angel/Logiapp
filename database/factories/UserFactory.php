<?php

namespace Database\Factories;

use App\Models\Group;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'group_id' => null,
            'willing_to_drive' => false,
            'car_seats' => null,
            'mpg' => null,
            'is_active' => true,
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }

    public function driver(): static
    {
        return $this->state(fn () => [
            'willing_to_drive' => true,
            'car_seats' => fake()->numberBetween(2, 5),
            'mpg' => fake()->randomFloat(1, 30, 55),
        ]);
    }

    public function passenger(): static
    {
        return $this->state(fn () => [
            'willing_to_drive' => false,
            'car_seats' => null,
            'mpg' => null,
        ]);
    }

    public function withGroup(Group $group): static
    {
        return $this->state(fn () => ['group_id' => $group->id]);
    }
}
