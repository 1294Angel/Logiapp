<?php

namespace Database\Factories;

use App\Models\Show;
use App\Models\ShowSignup;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ShowSignupFactory extends Factory
{
    protected $model = ShowSignup::class;

    public function definition(): array
    {
        return [
            'show_id'               => Show::factory(),
            'user_id'               => User::factory(),
            'role'                  => 'passenger',
            'status'                => 'pending',
            'needs_tent_space'      => false,
            'tent_spaces_available' => 0,
            'needs_re_sort'         => false,
        ];
    }

    public function driver(): static
    {
        return $this->state(fn () => ['role' => 'driver', 'status' => 'confirmed']);
    }

    public function passenger(): static
    {
        return $this->state(fn () => ['role' => 'passenger', 'status' => 'confirmed']);
    }
}
