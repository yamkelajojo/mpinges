<?php

namespace App\Services\Geocoding;

/**
 * Resolves the configured geocoder. Defaults to the deterministic mock so
 * local development and tests never depend on the network.
 */
class GeocoderManager
{
    public function geocoder(?string $name = null): Geocoder
    {
        $name ??= config('geocoding.driver', 'mock');

        return match ($name) {
            'nominatim' => new NominatimGeocoder(),
            'mock' => new MockGeocoder(),
            default => throw new \InvalidArgumentException("Unknown geocoder: {$name}"),
        };
    }

    public function coordinatesFor(
        string $line1,
        string $city,
        ?string $state = null,
        ?string $postal = null,
        string $country = 'ZA',
    ): ?Coordinates {
        return $this->geocoder()->geocode($line1, $city, $state, $postal, $country);
    }
}
