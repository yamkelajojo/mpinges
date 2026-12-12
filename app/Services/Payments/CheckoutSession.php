<?php

namespace App\Services\Payments;

/**
 * A hosted checkout handoff. The reference is stored on the payment so a
 * webhook or refund can be tied back to the gateway object.
 */
final class CheckoutSession
{
    public function __construct(
        public readonly string $url,
        public readonly string $reference,
        public readonly string $provider,
    ) {}
}
