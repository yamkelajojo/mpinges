<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;

/**
 * Payment seam (D4). Checkout and dispute refunds only depend on this
 * interface, so Stripe can be swapped for the local mock without touching
 * controllers or the dispute workflow.
 */
interface PaymentGateway
{
    public function createCheckout(Order $order): CheckoutSession;

    public function refund(Payment $payment, float $amount): RefundResult;

    public function name(): string;
}
