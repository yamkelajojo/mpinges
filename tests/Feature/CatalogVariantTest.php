<?php

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\UniqueConstraintViolationException;

/*
|--------------------------------------------------------------------------
| Catalog & variants (D10) — variant = size x color with SKU/price/stock
|--------------------------------------------------------------------------
*/

test('a product has variants', function () {
    $product = Product::factory()->hasVariants(3)->create();

    expect($product->variants)->toHaveCount(3);
});

test('a variant is a size x color with sku, price and stock', function () {
    $variant = ProductVariant::factory()->create([
        'size' => 'M',
        'color_name' => 'Black',
        'stock' => 5,
    ]);

    expect($variant->size)->toBe('M');
    expect($variant->color_name)->toBe('Black');
    expect($variant->isInStock())->toBeTrue();
});

test('an out-of-stock variant reports not in stock', function () {
    $variant = ProductVariant::factory()->outOfStock()->create();

    expect($variant->isInStock())->toBeFalse();
});

test('size + color is unique per product', function () {
    $product = Product::factory()->create();

    ProductVariant::factory()->create([
        'product_id' => $product->id,
        'size' => 'M',
        'color_name' => 'Red',
    ]);

    $this->expectException(UniqueConstraintViolationException::class);

    ProductVariant::factory()->create([
        'product_id' => $product->id,
        'size' => 'M',
        'color_name' => 'Red',
    ]);
});

test('flexible product attributes are cast to json', function () {
    $product = Product::factory()->create(['attributes' => ['fit' => 'slim']]);

    expect($product->attributes)->toBe(['fit' => 'slim']);
});
