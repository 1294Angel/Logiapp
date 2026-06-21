<?php

namespace Database\Factories;

use App\Models\Group;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Group>
 */
class GroupFactory extends Factory
{
    private static array $cities = [
        'Stoke', 'Derby', 'Birmingham', 'Coventry', 'Leicester',
        'Nottingham', 'Sheffield', 'Leeds', 'Manchester', 'Liverpool',
    ];

    public function definition(): array
    {
        $name = fake()->unique()->randomElement(static::$cities);

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => null,
            'is_active' => true,
        ];
    }
}
