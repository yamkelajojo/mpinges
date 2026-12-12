<?php

use App\Models\Order;
use App\Models\User;

test('the customer on an order can send and read encrypted chat', function () {
    $order = Order::factory()->create();

    $this->actingAs($order->customer)
        ->postJson("/api/orders/{$order->id}/chat", ['body' => 'Where is my parcel?'])
        ->assertCreated();

    $this->assertDatabaseMissing('chat_messages', ['ciphertext' => 'Where is my parcel?']);

    $this->actingAs($order->customer)
        ->getJson("/api/orders/{$order->id}/chat")
        ->assertOk()
        ->assertJsonPath('messages.0.body', 'Where is my parcel?');
});

test('an unrelated customer cannot read or write another order chat', function () {
    $order = Order::factory()->create();
    $other = User::factory()->role('customer')->create();

    $this->actingAs($other)
        ->getJson("/api/orders/{$order->id}/chat")
        ->assertForbidden();

    $this->actingAs($other)
        ->postJson("/api/orders/{$order->id}/chat", ['body' => 'Snooping'])
        ->assertForbidden();
});

test('staff can read an order chat', function () {
    $order = Order::factory()->create();
    $seller = User::factory()->role('seller')->create();

    $this->actingAs($order->customer)
        ->postJson("/api/orders/{$order->id}/chat", ['body' => 'Hello seller'])
        ->assertCreated();

    $this->actingAs($seller)
        ->getJson("/api/orders/{$order->id}/chat")
        ->assertOk()
        ->assertJsonPath('messages.0.body', 'Hello seller');
});
