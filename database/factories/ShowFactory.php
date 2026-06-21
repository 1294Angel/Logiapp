<?php

namespace Database\Factories;

use App\Models\Show;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ShowFactory extends Factory
{
    protected $model = Show::class;

    public function definition(): array
    {
        $name = fake()->words(3, true);

        return [
            'name'              => $name,
            'slug'              => Str::slug($name) . '-' . fake()->unique()->randomNumber(4),
            'location_name'     => fake()->company(),
            'location_address'  => fake()->address(),
            'start_date'        => now()->addMonths(2)->toDateString(),
            'end_date'          => now()->addMonths(2)->toDateString(),
            'public_from'       => now()->subDay(),
            'is_active'         => true,
            'auto_enrol_groups' => false,
        ];
    }
}
