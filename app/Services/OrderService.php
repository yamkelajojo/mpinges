<?php

namespace App\Services;

use App\Events\OrderStatusChanged;
use App\Models\Order;

/**
 * Order state transitions (D18 / pipeline). Every transition fires
 * OrderStatusChanged so notifications/observers can react.
 */
class OrderService
{
    /** @var array<string, list<string>> */
    private const FLOW = [
        'pending' => ['paid', 'cancelled'],
        'paid' => ['processing', 'cancelled'],
        'processing' => ['shipped', 'cancelled'],
        'shipped' => ['out_for_delivery', 'cancelled'],
        'out_for_delivery' => ['delivered', 'cancelled'],
        'delivered' => [],
        'cancelled' => [],
    ];

    public function markPaid(Order $order): Order
    {
        if ($order->status === 'paid') {
            return $order;
        }

        if (! in_array('paid', self::FLOW[$order->status] ?? [], true)) {
            throw new \InvalidArgumentException("Order {$order->id} cannot move from {$order->status} to paid.");
        }

        return $this->transition($order, 'paid');
    }

    public function transition(Order $order, string $to): Order
    {
        $from = $order->status;
        if ($from === $to) {
            return $order;
        }

        if (! in_array($to, self::FLOW[$from] ?? [], true)) {
            throw new \InvalidArgumentException("Order cannot move from {$from} to {$to}.");
        }

        $order->update(['status' => $to]);
        event(new OrderStatusChanged($order, $from, $to));

        return $order->fresh();
    }
}
