<?php

use App\Models\Order;
use App\Services\Delivery\AdapterManager;

/*
|--------------------------------------------------------------------------
| Orders pipeline (D18, D20) — pending -> paid -> ... -> delivered
|--------------------------------------------------------------------------
*/

test('a new order starts in pending status', function () {
    $order = Order::factory()->create();

    expect($order->status)->toBe('pending');
});

test('a paid order has paid status', function () {
    $order = Order::factory()->paid()->create();

    expect($order->status)->toBe('paid');
});

test('fulfilling a paid order creates a delivery that advances to delivered', function () {
    $order = Order::factory()->paid()->create();

    $manager = app(AdapterManager::class);
    $delivery = $manager->adapter('mock')->createShipment($order);

    while ($delivery->status !== 'delivered') {
        $delivery = $manager->adapter('mock')->advance($delivery);
    }

    expect($delivery->status)->toBe('delivered');
});
