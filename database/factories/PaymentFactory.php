<?php

namespace Database\Factories;

use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

class PaymentFactory extends Factory
{
    protected $model = \App\Models\Payment::class;

    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'stripe_id' => 'pi_'.fake()->regexify('[A-Za-z0-9]{16}'),
            'amount' => fake()->randomFloat(2, 100, 5000),
            'status' => 'pending',
            'method' => 'card',
        ];
    }

    public function paid(): static
    {
        return $this->state(fn () => ['status' => 'paid']);
    }
}
