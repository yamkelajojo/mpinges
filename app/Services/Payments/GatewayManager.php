<?php

namespace App\Services\Payments;

/**
 * Resolves the payment gateway. Stripe is used only when a secret AND the SDK
 * are available (or when explicitly configured); everything else falls back to
 * the local mock so the app stays fully usable offline.
 */
class GatewayManager
{
    public function gateway(?string $name = null): PaymentGateway
    {
        $name ??= $this->defaultDriver();

        return match ($name) {
            'stripe' => new StripeGateway(),
            'mock' => new MockGateway(),
            default => throw new \InvalidArgumentException("Unknown payment gateway: {$name}"),
        };
    }

    public function defaultDriver(): string
    {
        if (config('services.stripe.mock')) {
            return 'mock';
        }

        $hasStripe = config('services.stripe.secret')
            && class_exists(\Stripe\Checkout\Session::class);

        return $hasStripe ? 'stripe' : 'mock';
    }

    public function isMock(): bool
    {
        return $this->defaultDriver() === 'mock';
    }
}
