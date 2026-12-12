<?php

use App\Models\Order;
use App\Services\Delivery\AdapterManager;
use App\Services\Delivery\MockAdapter;
use App\Services\Delivery\PepAdapter;

/*
|--------------------------------------------------------------------------
| Delivery adapter (D5) — mock now, pep pluggable later.
|--------------------------------------------------------------------------
*/

test('mock adapter creates a delivery in processing with a reference', function () {
    $order = Order::factory()->create();

    $delivery = app(AdapterManager::class)->adapter('mock')->createShipment($order);

    expect($delivery->adapter)->toBe('mock');
    expect($delivery->status)->toBe('processing');
    expect($delivery->reference)->not->toBeNull();
});

test('mock adapter advances through the full status flow to delivered', function () {
    $order = Order::factory()->create();

    $manager = app(AdapterManager::class);
    $delivery = $manager->adapter('mock')->createShipment($order);

    $seen = [];
    while ($delivery->status !== 'delivered') {
        $delivery = $manager->adapter('mock')->advance($delivery);
        $seen[] = $delivery->status;
        if (count($seen) > 20) {
            break;
        }
    }

    expect($delivery->status)->toBe('delivered');
    expect($seen)->toContain('shipped');
});

test('pep adapter is a placeholder and throws until implemented', function () {
    $order = Order::factory()->create();

    expect(fn () => app(AdapterManager::class)->adapter('pep')->createShipment($order))
        ->toThrow(\BadMethodCallException::class);
});

test('adapter manager resolves the configured default', function () {
    expect(app(AdapterManager::class)->adapter())
        ->toBeInstanceOf(MockAdapter::class);

    expect(app(AdapterManager::class)->adapter('pep'))
        ->toBeInstanceOf(PepAdapter::class);
});
