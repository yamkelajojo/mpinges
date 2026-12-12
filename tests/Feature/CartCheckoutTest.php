<?php

use App\Models\Address;
use App\Models\Cart;
use App\Models\ProductVariant;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| Cart & checkout (D15, D16) — streamlined, guest allowed.
| These feature endpoints are built in the implementation phase; marked todo
| so the suite stays green and documents the contract.
|--------------------------------------------------------------------------
*/

test('authenticated customer can add a variant to the cart', function () {
    $user = User::factory()->role('customer')->create();
    $variant = ProductVariant::factory()->create();

    $this->actingAs($user)
        ->postJson('/api/cart/items', [
            'product_variant_id' => $variant->id,
            'quantity' => 2,
        ])
        ->assertCreated();

    $this->assertDatabaseHas('cart_items', [
        'product_variant_id' => $variant->id,
        'quantity' => 2,
    ]);
});

test('guest can reach a streamlined checkout', function () {
    // D16: optional guest checkout (no auth required).
    $this->get('/checkout')->assertOk();
});

test('checkout totals are subtotal + shipping = total', function () {
    $user = User::factory()->role('customer')->create();
    $address = Address::factory()->for($user)->create();
    $variant = ProductVariant::factory()->create(['price' => 100, 'stock' => 10]);
    $cart = Cart::create(['user_id' => $user->id]);
    $cart->items()->create([
        'product_variant_id' => $variant->id,
        'quantity' => 2,
        'unit_price' => 100,
    ]);

    $response = $this->actingAs($user)->postJson('/api/checkout', [
        'address_id' => $address->id,
    ]);

    $response->assertCreated();
    expect((float) $response->json('subtotal'))->toBe(200.0);
    expect((float) $response->json('shipping'))->toBe(99.0);
    expect((float) $response->json('total'))->toBe(299.0);

    $this->assertDatabaseHas('orders', [
        'customer_id' => $user->id,
        'subtotal' => 200,
        'shipping' => 99,
        'total' => 299,
    ]);
});
