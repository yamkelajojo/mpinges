<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;

/**
 * Stripe Checkout implementation. The SDK is optional locally; the manager
 * only selects this gateway when the secret and the SDK are both present.
 */
class StripeGateway implements PaymentGateway
{
    public function createCheckout(Order $order): CheckoutSession
    {
        $secret = config('services.stripe.secret');

        if (! $secret || ! class_exists(\Stripe\Checkout\Session::class)) {
            throw new \RuntimeException('Stripe is not configured.');
        }

        \Stripe\Stripe::setApiKey($secret);

        $session = \Stripe\Checkout\Session::create([
            'mode' => 'payment',
            'success_url' => route('checkout.success', $order).'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('checkout'),
            'customer_email' => $order->guest_email ?: $order->customer?->email,
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => 'zar',
                    'unit_amount' => (int) round($order->total * 100),
                    'product_data' => ['name' => "Mpinge order #{$order->id}"],
                ],
            ]],
            'metadata' => ['order_id' => (string) $order->id],
        ]);

        return new CheckoutSession(
            url: $session->url,
            reference: $session->id,
            provider: 'stripe',
        );
    }

    public function refund(Payment $payment, float $amount): RefundResult
    {
        $secret = config('services.stripe.secret');

        if (! $secret || ! $payment->stripe_id) {
            return RefundResult::failed('This payment has no Stripe reference.', $amount);
        }

        if (! class_exists(\Stripe\Refund::class)) {
            return RefundResult::failed('The Stripe SDK is not installed.', $amount);
        }

        \Stripe\Stripe::setApiKey($secret);

        try {
            $refund = \Stripe\Refund::create([
                'payment_intent' => $payment->stripe_id,
                'amount' => (int) round($amount * 100),
            ]);
        } catch (\Throwable $e) {
            return RefundResult::failed($e->getMessage(), $amount);
        }

        return new RefundResult(
            successful: ($refund->status ?? null) !== 'failed',
            reference: $refund->id ?? null,
            amount: $amount,
            message: $refund->status ?? null,
        );
    }

    public function name(): string
    {
        return 'stripe';
    }
}
