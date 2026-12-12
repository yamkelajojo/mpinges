<?php

/*
|--------------------------------------------------------------------------
| Delivery Configuration
|--------------------------------------------------------------------------
|
| The delivery module uses an adapter interface so we can simulate fulfilment
| now (mock) and plug in the real PEP/Pax courier later without touching
| business logic. See PLAN.md D5 / D18.
|
| Adapters:
|   - mock : simulates status progression (no external API)
|   - pep  : PEP/Pax courier API (placeholder until the API is known)
|
*/

return [

    'default' => env('DELIVERY_ADAPTER', 'mock'),

    'adapters' => [
        'mock' => [
            'driver' => 'mock',
            // seconds between simulated status steps when progressing a parcel
            'step_delay_seconds' => 0,
        ],
        'pep' => [
            'driver' => 'pep',
            'api_base_url' => env('PEP_API_BASE_URL'),
            'api_key' => env('PEP_API_KEY'),
        ],
    ],

    // Statuses a parcel moves through (Polaris Steps timeline, D18)
    'statuses' => [
        'paid',
        'processing',
        'shipped',
        'out_for_delivery',
        'delivered',
        'cancelled',
    ],

    // Google Maps deep-link builder (D8)
    'google_maps_url' => 'https://www.google.com/maps/search/?api=1&query=',

];
