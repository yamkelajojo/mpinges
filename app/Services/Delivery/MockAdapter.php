<?php

namespace App\Services\Delivery;

use App\Models\Delivery;
use App\Models\Order;
use Illuminate\Support\Facades\Config;

/**
 * Mock delivery adapter (D5). Simulates a courier locally so the full
 * fulfilment + tracking UX can be built and tested before the real
 * PEP/Pax API is known. No external calls.
 */
class MockAdapter implements DeliveryAdapterInterface
{
    public function createShipment(Order $order, array $meta = []): Delivery
    {
        if ($order->delivery) {
            return $order->delivery;
        }

        return Delivery::create([
            'order_id' => $order->id,
            'adapter' => 'mock',
            'reference' => 'MOCK-'.strtoupper(substr(md5((string) $order->id.uniqid()), 0, 10)),
            'status' => 'processing',
            'status_updates' => [['status' => 'processing', 'at' => now()->toIso8601String()]],
        ]);
    }

    public function advance(Delivery $delivery): Delivery
    {
        $terminal = ['delivered', 'cancelled'];
        if (in_array($delivery->status, $terminal, true)) {
            return $delivery->fresh();
        }

        $flow = Config::get('delivery.statuses');
        $idx = array_search($delivery->status, $flow, true);
        $next = $flow[min(($idx === false ? 0 : $idx) + 1, count($flow) - 1)] ?? $delivery->status;

        $updates = $delivery->status_updates ?? [];
        $updates[] = ['status' => $next, 'at' => now()->toIso8601String()];

        $delivery->update(['status' => $next, 'status_updates' => $updates]);

        return $delivery->fresh();
    }

    public function trackingUrl(?Delivery $delivery): ?string
    {
        return $delivery ? route('orders.show', $delivery->order_id) : null;
    }
}
