<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    protected $model = \App\Models\Product::class;

    public function definition(): array
    {
        return [
            'title' => fake()->words(3, true),
            'slug' => fake()->unique()->slug(),
            'description' => fake()->sentence(),
            'category' => fake()->randomElement(['women', 'men', 'kids', 'unisex', 'accessories']),
            'subcategory' => fake()->word(),
            'base_price' => fake()->randomFloat(2, 50, 2000),
            'images' => [fake()->imageUrl()],
            'rating_rate' => fake()->randomFloat(2, 1, 5),
            'rating_count' => fake()->numberBetween(0, 500),
            'material' => fake()->word(),
            'brand' => fake()->company(),
            'season' => fake()->randomElement(['spring', 'summer', 'autumn', 'winter']),
            'attributes' => ['fit' => fake()->word()],
            'status' => 'active',
        ];
    }
}
