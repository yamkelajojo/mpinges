<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class DisputeFactory extends Factory
{
    protected $model = \App\Models\Dispute::class;

    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'customer_id' => User::factory()->role('customer'),
            'reason' => fake()->sentence(3),
            'note' => fake()->sentence(),
            'status' => 'open',
        ];
    }
}
