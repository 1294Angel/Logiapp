<?php

namespace Database\Factories;

use App\Models\PickupLocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PickupLocation>
 */
class PickupLocationFactory extends Factory
{
    private static array $labels = ['Home', 'Work', 'Park & Ride', 'Town Centre', 'Train Station'];

    public function definition(): array
    {
        $streetNumber = fake()->numberBetween(1, 200);
        $street = fake()->streetName();
        $town = fake()->randomElement(['Stoke-on-Trent', 'Derby', 'Birmingham', 'Coventry', 'Leicester', 'Nottingham']);
        $postcode = strtoupper(fake()->bothify('??# #??'));

        return [
            'label' => fake()->randomElement(static::$labels),
            'address' => "{$streetNumber} {$street}, {$town}, {$postcode}",
            'lat' => null,
            'lng' => null,
            'is_default' => false,
        ];
    }
}
