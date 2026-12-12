<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ChatMessageFactory extends Factory
{
    protected $model = \App\Models\ChatMessage::class;

    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'sender_id' => User::factory(),
            'body' => fake()->sentence(), // set via setBodyAttribute -> encrypted at rest
        ];
    }
}
