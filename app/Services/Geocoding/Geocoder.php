<?php

namespace App\Services\Geocoding;

/**
 * Geocoding seam (D8): addresses turn into map coordinates through this
 * interface, so the offline mock and a real provider are interchangeable.
 */
interface Geocoder
{
    public function geocode(
        string $line1,
        string $city,
        ?string $state,
        ?string $postal,
        string $country,
    ): ?Coordinates;

    public function name(): string;
}
