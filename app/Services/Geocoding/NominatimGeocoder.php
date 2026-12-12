<?php

namespace App\Services\Geocoding;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * OpenStreetMap Nominatim geocoder (no API key required). Used when
 * GEOCODER_DRIVER=nominatim; failures fall back to "no coordinates" rather
 * than breaking checkout.
 */
class NominatimGeocoder implements Geocoder
{
    public function geocode(
        string $line1,
        string $city,
        ?string $state,
        ?string $postal,
        string $country,
    ): ?Coordinates {
        $query = collect([$line1, $city, $state, $postal, $country])
            ->filter()
            ->implode(', ');

        try {
            $response = Http::withHeaders([
                'User-Agent' => config('geocoding.user_agent'),
            ])->timeout(6)->get(config('geocoding.nominatim_url'), [
                'q' => $query,
                'format' => 'jsonv2',
                'limit' => 1,
                'countrycodes' => strtolower($country),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Geocoding request failed', ['error' => $e->getMessage()]);

            return null;
        }

        $result = $response->json('0');

        if (! is_array($result) || ! isset($result['lat'], $result['lon'])) {
            return null;
        }

        return new Coordinates((float) $result['lat'], (float) $result['lon']);
    }

    public function name(): string
    {
        return 'nominatim';
    }
}
