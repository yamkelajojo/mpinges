<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    // Stripe webhook entrypoint (D4 / Cashier). The signature is verified when
    // STRIPE_WEBHOOK_SECRET is configured; order metadata drives the update.
    public function stripe(Request $request, OrderService $orderService): JsonResponse
    {
        $payload = $request->all();
        $secret = config('services.stripe.webhook_secret');

        if ($secret && class_exists(\Stripe\Webhook::class)) {
            try {
                $event = \Stripe\Webhook::constructEvent(
                    $request->getContent(),
                    $request->header('Stripe-Signature', ''),
                    $secret,
                );
                $payload = $event->toArray();
            } catch (\Throwable $e) {
                Log::warning('Stripe webhook signature rejected', ['error' => $e->getMessage()]);

                return response()->json(['error' => 'Invalid signature'], 400);
            }
        }

        if (($payload['type'] ?? null) === 'checkout.session.completed') {
            $orderId = $payload['data']['object']['metadata']['order_id'] ?? null;

            if ($orderId && $order = Order::find($orderId)) {
                $orderService->markPaid($order);
                $order->payment?->update([
                    'status' => 'paid',
                    'stripe_id' => $payload['data']['object']['id'] ?? $order->payment?->stripe_id,
                ]);
            }
        }

        return response()->json(['ok' => true]);
    }
}
