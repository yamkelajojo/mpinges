<?php

namespace App\Services\Geocoding;

final class Coordinates
{
    public function __construct(
        public readonly float $lat,
        public readonly float $lng,
    ) {}

    public function toArray(): array
    {
        return ['lat' => $this->lat, 'lng' => $this->lng];
    }
}
