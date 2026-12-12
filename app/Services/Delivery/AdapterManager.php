<?php

namespace App\Services\Delivery;

use Illuminate\Support\Facades\Config;

/**
 * Resolves the configured delivery adapter (D5). Swapping mock -> pep at
 * deploy time is a single env/config change; no calling code changes.
 */
class AdapterManager
{
    public function adapter(?string $name = null): DeliveryAdapterInterface
    {
        $name = $name ?? Config::get('delivery.default');

        return match ($name) {
            'mock' => new MockAdapter(),
            'pep' => new PepAdapter(),
            default => throw new \InvalidArgumentException("Unknown delivery adapter: {$name}"),
        };
    }
}
