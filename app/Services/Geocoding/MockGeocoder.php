<?php

namespace App\Services\Geocoding;

/**
 * Deterministic offline geocoder. Known South African cities resolve to their
 * centres; anything else hashes into the country's bounding box so the map
 * always has a plausible, stable point without a network call.
 */
class MockGeocoder implements Geocoder
{
    /** @var array<string, array{0: float, 1: float}> */
    private const CITIES = [
        'johannesburg' => [-26.2041, 28.0473],
        'sandton' => [-26.1076, 28.0567],
        'pretoria' => [-25.7461, 28.1881],
        'cape town' => [-33.9249, 18.4241],
        'durban' => [-29.8587, 31.0218],
        'gqeberha' => [-33.9608, 25.6022],
        'port elizabeth' => [-33.9608, 25.6022],
        'bloemfontein' => [-29.0852, 26.1596],
        'polokwane' => [-23.9045, 29.4689],
        'mbombela' => [-25.4753, 30.9694],
        'nelspruit' => [-25.4753, 30.9694],
        'kimberley' => [-28.7282, 24.7499],
        'east london' => [-33.0153, 27.9116],
        'stellenbosch' => [-33.9321, 18.8602],
    ];

    public function geocode(
        string $line1,
        string $city,
        ?string $state,
        ?string $postal,
        string $country,
    ): ?Coordinates {
        $key = strtolower(trim($city));

        if (isset(self::CITIES[$key])) {
            return new Coordinates(...self::CITIES[$key]);
        }

        // Stable fallback inside South Africa's bounding box.
        $hash = crc32(strtolower(trim("{$line1}|{$city}|{$state}|{$postal}|{$country}")));
        $lat = -34.8 + (($hash % 10000) / 10000) * (34.8 - 22.1);
        $lng = 16.4 + ((intdiv($hash, 10000) % 10000) / 10000) * (32.8 - 16.4);

        return new Coordinates(round($lat, 7), round($lng, 7));
    }

    public function name(): string
    {
        return 'mock';
    }
}
