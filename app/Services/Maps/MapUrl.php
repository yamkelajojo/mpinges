<?php

namespace App\Services\Maps;

use Illuminate\Support\Facades\Config;

/**
 * Map URL builders (D8): Google Maps deep link for turn-by-turn, plus an
 * OpenStreetMap link for the embedded map.
 */
final class MapUrl
{
    public static function google(array $address): string
    {
        $parts = array_filter([
            $address['line1'] ?? null,
            $address['city'] ?? null,
            $address['state'] ?? null,
            $address['postal'] ?? null,
            $address['country'] ?? null,
        ]);

        return Config::get('delivery.google_maps_url').rawurlencode(implode(', ', $parts));
    }

    public static function openStreetMap(float $lat, float $lng): string
    {
        return "https://www.openstreetmap.org/?mlat={$lat}&mlon={$lng}#map=15/{$lat}/{$lng}";
    }
}
