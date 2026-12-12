<?php

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

/*
|--------------------------------------------------------------------------
| Admin catalog (D10/D20) — full product editor, variant lifecycle,
| archive-instead-of-delete.
|--------------------------------------------------------------------------
*/

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

function catalogSeller(): User
{
    $seller = User::factory()->role('seller')->create();
    $seller->assignRole('seller');

    return $seller;
}

function catalogPayload(array $overrides = []): array
{
    return array_merge([
        'title' => 'Midnight Wrap Dress',
        'description' => 'A considered evening piece.',
        'category' => 'women',
        'base_price' => 749.00,
        'material' => 'Silk',
        'brand' => 'Mpinge',
        'season' => 'Summer',
        'status' => 'active',
        'images' => [
            'https://fakestoreapi.com/img/71HblAHs5xL._AC_UY879_-2.jpg',
            'https://fakestoreapi.com/img/71z3kpMAYsL._AC_UY879_.jpg',
        ],
    ], $overrides);
}

function variantPayload(array $overrides = []): array
{
    return array_merge([
        'size' => 'M',
        'color_name' => 'Onyx',
        'color_hex' => '#1a1a1a',
        'price' => 749.00,
        'stock' => 6,
    ], $overrides);
}

test('a seller can update a product with metadata and image urls', function () {
    $product = Product::factory()->create();

    $this->actingAs(catalogSeller())
        ->patch("/admin/catalog/{$product->id}", catalogPayload([
            'title' => 'Updated Wrap Dress',
            'status' => 'draft',
        ]))
        ->assertRedirect();

    $product->refresh();

    expect($product->title)->toBe('Updated Wrap Dress')
        ->and($product->status)->toBe('draft')
        ->and($product->material)->toBe('Silk')
        ->and($product->images)->toHaveCount(2)
        ->and($product->images[0])->toContain('fakestoreapi.com');
});

test('a seller can add another variant to a product', function () {
    $product = Product::factory()->create();

    $this->actingAs(catalogSeller())
        ->post("/admin/catalog/{$product->id}/variants", variantPayload([
            'size' => 'L',
            'color_name' => 'Blush',
            'color_hex' => '#f4b6cd',
        ]))
        ->assertRedirect();

    $this->assertDatabaseHas('product_variants', [
        'product_id' => $product->id,
        'size' => 'L',
        'color_name' => 'Blush',
        'stock' => 6,
    ]);
});

test('a seller can update a variant price and stock', function () {
    $variant = ProductVariant::factory()->create(['price' => 100, 'stock' => 2]);

    $this->actingAs(catalogSeller())
        ->patch("/admin/catalog/{$variant->product_id}/variants/{$variant->id}", [
            'price' => 129.50,
            'stock' => 9,
        ])
        ->assertRedirect();

    expect((float) $variant->fresh()->price)->toBe(129.5)
        ->and($variant->fresh()->stock)->toBe(9);
});

test('a variant that was never ordered can be deleted', function () {
    $variant = ProductVariant::factory()->create();

    $this->actingAs(catalogSeller())
        ->delete("/admin/catalog/{$variant->product_id}/variants/{$variant->id}")
        ->assertRedirect();

    $this->assertDatabaseMissing('product_variants', ['id' => $variant->id]);
});

test('a variant that appears in an order cannot be deleted', function () {
    $variant = ProductVariant::factory()->create();
    $order = Order::factory()->create();
    OrderItem::factory()->for($order)->create(['product_variant_id' => $variant->id]);

    $this->actingAs(catalogSeller())
        ->delete("/admin/catalog/{$variant->product_id}/variants/{$variant->id}")
        ->assertRedirect()
        ->assertSessionHas('error');

    $this->assertDatabaseHas('product_variants', ['id' => $variant->id]);
    $this->assertDatabaseHas('order_items', ['product_variant_id' => $variant->id]);
});

test('deleting a product archives it instead of destroying order history', function () {
    $product = Product::factory()->create(['status' => 'active']);

    $this->actingAs(catalogSeller())
        ->delete("/admin/catalog/{$product->id}")
        ->assertRedirect();

    $this->assertDatabaseHas('products', ['id' => $product->id, 'status' => 'archived']);
});

test('duplicate size and colour variants are rejected', function () {
    $product = Product::factory()->create();
    ProductVariant::factory()->create([
        'product_id' => $product->id,
        'size' => 'M',
        'color_name' => 'Onyx',
    ]);

    $this->actingAs(catalogSeller())
        ->post("/admin/catalog/{$product->id}/variants", variantPayload([
            'size' => 'M',
            'color_name' => 'Onyx',
        ]))
        ->assertSessionHasErrors(['size']);

    expect($product->variants()->count())->toBe(1);
});

test('an archived product disappears from the shop', function () {
    $product = Product::factory()->create(['title' => 'Archived Piece', 'status' => 'archived']);
    Product::factory()->create(['title' => 'Live Piece', 'status' => 'active']);

    $this->get('/shop')
        ->assertInertia(fn (Assert $page) => $page
            ->component('Shop')
            ->where('products.data', fn ($rows) => collect($rows)->pluck('title')->all() === ['Live Piece']));
});
