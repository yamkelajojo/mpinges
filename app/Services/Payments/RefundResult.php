<?php

namespace App\Services\Payments;

/**
 * Outcome of a refund request. The mock gateway always succeeds locally;
 * the Stripe gateway returns the real refund object's id.
 */
final class RefundResult
{
    public function __construct(
        public readonly bool $successful,
        public readonly ?string $reference,
        public readonly float $amount,
        public readonly ?string $message = null,
    ) {}

    public static function failed(string $message, float $amount): self
    {
        return new self(false, null, $amount, $message);
    }
}
