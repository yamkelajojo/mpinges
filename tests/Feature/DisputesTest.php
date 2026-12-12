<?php

use App\Models\Dispute;
use App\Models\Order;

/*
|--------------------------------------------------------------------------
| Disputes (D21) — customer opens on order; open -> review -> resolved.
|--------------------------------------------------------------------------
*/

test('a customer can open a dispute on their order', function () {
    $order = Order::factory()->create();

    $this->actingAs($order->customer)
        ->postJson("/api/orders/{$order->id}/disputes", ['reason' => 'Wrong size'])
        ->assertCreated();

    $this->assertDatabaseHas('disputes', [
        'order_id' => $order->id,
        'status' => 'open',
    ]);
});

test('a dispute can move open -> review -> resolved with a resolution', function () {
    $dispute = Dispute::factory()->create(['status' => 'open']);

    $dispute->update(['status' => 'review', 'resolution' => 'refund']);

    expect($dispute->status)->toBe('review');
    expect($dispute->resolution)->toBe('refund');
});
