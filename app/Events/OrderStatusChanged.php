<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired whenever an order changes status (D22 notifications).
 *
 * The listener is registered in AppServiceProvider so the event stays a
 * plain domain event and does not depend on listener-discovery attributes.
 */
class OrderStatusChanged
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Order $order,
        public string $from,
        public string $to,
    ) {
    }
}
