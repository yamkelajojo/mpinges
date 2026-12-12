<?php

use App\Models\Address;
use App\Models\Cart;
use App\Models\ProductVariant;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| Address geocoding (D8) — the map needs coordinates, from real or mock
| geocoding, so an address never renders as an empty map.
|--------------------------------------------------------------------------
*/

test('a saved address is geocoded when coordinates are missing', function () {
    $user = User::factory()->role('customer')->create();

    $this->actingAs($user)->post('/account/addresses', [
        'line1' => '1 Mandela Square',
        'city' => 'Johannesburg',
        'country' => 'ZA',
    ])->assertRedirect();

    $address = $user->addresses()->firstOrFail();

    expect((float) $address->lat)->toBeGreaterThan(-35)
        ->and((float) $address->lat)->toBeLessThan(-22)
        ->and((float) $address->lng)->toBeGreaterThan(16)
        ->and((float) $address->lng)->toBeLessThan(33);
});

test('checkout geocodes a new delivery address', function () {
    $user = User::factory()->role('customer')->create();
    $variant = ProductVariant::factory()->create(['price' => 100, 'stock' => 10]);
    $cart = Cart::create(['user_id' => $user->id]);
    $cart->items()->create([
        'product_variant_id' => $variant->id,
        'quantity' => 1,
        'unit_price' => 100,
    ]);

    $this->actingAs($user)->postJson('/api/checkout', [
        'line1' => '10 Beach Road',
        'city' => 'Cape Town',
        'country' => 'ZA',
    ])->assertCreated();

    $address = Address::latest('id')->firstOrFail();

    expect($address->lat)->not->toBeNull()
        ->and($address->lng)->not->toBeNull();
});

test('coordinates supplied by the customer are not overwritten', function () {
    $user = User::factory()->role('customer')->create();

    $this->actingAs($user)->post('/account/addresses', [
        'line1' => '1 Custom Road',
        'city' => 'Durban',
        'country' => 'ZA',
        'lat' => -29.1234567,
        'lng' => 31.7654321,
    ])->assertRedirect();

    $address = $user->addresses()->firstOrFail();

    expect((float) $address->lat)->toBe(-29.1234567)
        ->and((float) $address->lng)->toBe(31.7654321);
});
