<?php

use App\Services\Maps\MapUrl;

/*
|--------------------------------------------------------------------------
| Maps (D8) — Google Maps deep link + OpenStreetMap embed URL.
|--------------------------------------------------------------------------
*/

test('google maps deep link is built from an address', function () {
    $url = MapUrl::google([
        'line1' => '1 Main Road',
        'city' => 'Johannesburg',
        'country' => 'ZA',
    ]);

    expect($url)->toStartWith('https://www.google.com/maps/search/?api=1&query=');
    expect($url)->toContain('Johannesburg');
    expect($url)->toContain('ZA');
});

test('openstreetmap link is built from coordinates', function () {
    $url = MapUrl::openStreetMap(-26.2041, 28.0473);

    expect($url)->toContain('openstreetmap.org');
    expect($url)->toContain('28.0473');
});
