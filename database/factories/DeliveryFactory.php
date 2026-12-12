<?php

namespace Database\Factories;

use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

class DeliveryFactory extends Factory
{
    protected $model = \App\Models\Delivery::class;

    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'adapter' => 'mock',
            'reference' => fake()->uuid(),
            'status' => 'pending',
            'status_updates' => [],
        ];
    }
}
