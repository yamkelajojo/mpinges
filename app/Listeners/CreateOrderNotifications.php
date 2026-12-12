<?php

namespace App\Listeners;

use App\Events\OrderStatusChanged;
use App\Models\Notification;
use Illuminate\Support\Facades\Mail;

/**
 * Creates an in-app notification for the customer on every order status
 * change (D22). Email delivery is added later via Mailables.
 */
class CreateOrderNotifications
{
    public function handle(OrderStatusChanged $event): void
    {
        if (! $event->order->customer_id) {
            return;
        }

        $subject = 'Order '.$event->to;
        $body = "Your order #{$event->order->id} is now {$event->to}.";

        Notification::create([
            'user_id' => $event->order->customer_id,
            'type' => 'order.'.$event->to,
            'channel' => 'in_app',
            'subject' => $subject,
            'body' => $body,
        ]);

        if ($email = $event->order->customer?->email) {
            Mail::raw($body, fn ($message) => $message->to($email)->subject($subject));
        }
    }
}
