<?php

use App\Models\Address;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| Payments (D4) — Stripe when configured, a local mock otherwise.
|--------------------------------------------------------------------------
*/

test('checkout falls back to the mock gateway and completes payment locally', function () {
    config(['services.stripe.secret' => null, 'services.stripe.mock' => null]);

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

    $order = Order::latest('id')->first();
    $url = $response->json('checkout_url');

    expect($url)->toContain("/checkout/mock/{$order->id}");

    $this->actingAs($user)->get($url)->assertRedirect(route('checkout.success', $order));

    expect($order->fresh()->status)->toBe('paid')
        ->and($order->payment->fresh()->status)->toBe('paid')
        ->and($order->payment->fresh()->stripe_id)->toStartWith('mock_cs_');
});

test('a signed stripe webhook marks a pending order paid', function () {
    $order = Order::factory()->create(['status' => 'pending']);
    Payment::factory()->for($order)->create([
        'amount' => $order->total,
        'status' => 'pending',
    ]);

    $this->postJson('/api/stripe/webhook', [
        'type' => 'checkout.session.completed',
        'data' => [
            'object' => [
                'id' => 'cs_test_123',
                'metadata' => ['order_id' => (string) $order->id],
            ],
        ],
    ])->assertOk();

    expect($order->fresh()->status)->toBe('paid')
        ->and($order->payment->fresh()->status)->toBe('paid')
        ->and($order->payment->fresh()->stripe_id)->toBe('cs_test_123');
});

test('a guest cannot open the mock payment page for somebody else order', function () {
    $order = Order::factory()->create(['status' => 'pending']);

    $this->get(route('checkout.mock', $order))->assertForbidden();
});
