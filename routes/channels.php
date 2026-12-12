<?php

use App\Models\Order;
use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast channels
|--------------------------------------------------------------------------
| Only the customer on the order and boutique staff may subscribe to an
| order's private chat/status channel (D7/D19).
*/

Broadcast::channel('orders.{orderId}', function ($user, $orderId) {
    $order = Order::find($orderId);

    return $order && (
        $user->id === $order->customer_id
        || in_array($user->role, ['seller', 'supervisor', 'developer'], true)
    );
});
