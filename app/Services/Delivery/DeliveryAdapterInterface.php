<?php

namespace App\Services\Delivery;

use App\Models\Delivery;
use App\Models\Order;

interface DeliveryAdapterInterface
{
    /** Create a shipment for an order and return the Delivery record. */
    public function createShipment(Order $order, array $meta = []): Delivery;

    /** Advance the parcel one step along the status flow. */
    public function advance(Delivery $delivery): Delivery;

    /** Public tracking URL (or null when unavailable). */
    public function trackingUrl(?Delivery $delivery): ?string;
}
