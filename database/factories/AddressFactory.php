<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class AddressFactory extends Factory
{
    protected $model = \App\Models\Address::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'line1' => fake()->streetAddress(),
            'line2' => null,
            'city' => fake()->city(),
            'state' => fake()->state(),
            'postal' => fake()->postcode(),
            'country' => 'ZA',
            'lat' => fake()->latitude(-35, -22),
            'lng' => fake()->longitude(16, 33),
        ];
    }
}
