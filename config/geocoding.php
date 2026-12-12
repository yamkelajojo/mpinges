<?php

/*
|--------------------------------------------------------------------------
| Geocoding
|--------------------------------------------------------------------------
|
| The map needs coordinates for every address. The mock geocoder is
| deterministic and offline; nominatim uses OpenStreetMap and needs no key.
|
*/

return [

    'driver' => env('GEOCODER_DRIVER', 'mock'),

    'nominatim_url' => env('GEOCODER_NOMINATIM_URL', 'https://nominatim.openstreetmap.org/search'),

    'user_agent' => env('GEOCODER_USER_AGENT', 'MpingeBoutique/1.0 (hello@mpinge.test)'),

];
