<?php

namespace App\Services\Delivery;

use App\Models\Delivery;
use App\Models\Order;

/**
 * PEP/Pax courier adapter (D5). Placeholder until the real API is known;
 * the interface is fixed so swapping adapters at deploy time is a config change.
 */
class PepAdapter implements DeliveryAdapterInterface
{
    public function createShipment(Order $order, array $meta = []): Delivery
    {
        throw new \BadMethodCallException('PEP adapter not implemented yet (D5).');
    }

    public function advance(Delivery $delivery): Delivery
    {
        throw new \BadMethodCallException('PEP adapter not implemented yet (D5).');
    }

    public function trackingUrl(?Delivery $delivery): ?string
    {
        throw new \BadMethodCallException('PEP adapter not implemented yet (D5).');
    }
}
