<?php

use App\Models\Order;
use App\Models\User;
use Database\Seeders\RoleSeeder;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

test('a seller can add a product and its first variant', function () {
    $seller = User::factory()->role('seller')->create();
    $seller->assignRole('seller');

    $this->actingAs($seller)
        ->post('/admin/catalog', [
            'title' => 'Test Slip Dress',
            'category' => 'women',
            'base_price' => 499.99,
            'description' => 'A test piece.',
            'size' => 'M',
            'color_name' => 'Rose',
            'color_hex' => '#da1884',
            'stock' => 7,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('products', ['title' => 'Test Slip Dress']);
    $this->assertDatabaseHas('product_variants', ['size' => 'M', 'color_name' => 'Rose', 'stock' => 7]);
});

test('a supervisor is blocked from the catalog but can see admin orders', function () {
    $supervisor = User::factory()->role('supervisor')->create();
    $supervisor->assignRole('supervisor');

    $this->actingAs($supervisor)->get('/admin/catalog')->assertForbidden();
    $this->actingAs($supervisor)->get('/admin/orders')->assertOk();
});

test('a seller can mark a pending order paid', function () {
    $seller = User::factory()->role('seller')->create();
    $seller->assignRole('seller');
    $order = Order::factory()->create(['status' => 'pending']);

    $this->actingAs($seller)
        ->postJson("/api/admin/orders/{$order->id}/paid")
        ->assertOk();

    expect($order->fresh()->status)->toBe('paid');
});

test('a supervisor cannot mark an order paid', function () {
    $supervisor = User::factory()->role('supervisor')->create();
    $supervisor->assignRole('supervisor');
    $order = Order::factory()->create(['status' => 'pending']);

    $this->actingAs($supervisor)
        ->postJson("/api/admin/orders/{$order->id}/paid")
        ->assertForbidden();
});
