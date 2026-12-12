<?php

use App\Models\Notification;
use App\Models\Order;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| Notifications (D22) — email + in-app, fired on order events.
|--------------------------------------------------------------------------
*/

test('an in-app notification can be created and marked read', function () {
    $user = User::factory()->create();

    $notification = Notification::create([
        'user_id' => $user->id,
        'type' => 'order.placed',
        'channel' => 'in_app',
        'subject' => 'Order placed',
        'read_at' => null,
    ]);

    expect($notification->read_at)->toBeNull();

    $notification->markRead();

    expect($notification->fresh()->read_at)->not->toBeNull();
});

test('an order status change fires an in-app notification', function () {
    $order = Order::factory()->paid()->create();

    app(\App\Services\OrderService::class)->transition($order, 'processing');

    $this->assertDatabaseHas('notifications', [
        'user_id' => $order->customer_id,
        'type' => 'order.processing',
    ]);
});
