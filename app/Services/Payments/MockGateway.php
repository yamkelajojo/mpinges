<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Str;

/**
 * Local payment simulator. It issues a local checkout URL that marks the
 * order paid, and refunds succeed with a mock reference. This keeps the whole
 * order/refund lifecycle exercisable without Stripe credentials.
 */
class MockGateway implements PaymentGateway
{
    public function createCheckout(Order $order): CheckoutSession
    {
        return new CheckoutSession(
            url: route('checkout.mock', $order),
            reference: 'mock_cs_'.$order->id.'_'.Str::lower(Str::random(8)),
            provider: 'mock',
        );
    }

    public function refund(Payment $payment, float $amount): RefundResult
    {
        return new RefundResult(
            successful: true,
            reference: 'mock_re_'.$payment->id.'_'.Str::lower(Str::random(8)),
            amount: $amount,
            message: 'Mock refund accepted.',
        );
    }

    public function name(): string
    {
        return 'mock';
    }
}
