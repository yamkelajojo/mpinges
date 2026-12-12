<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CatalogController extends Controller
{
    public const CATEGORIES = ['women', 'men', 'kids', 'unisex', 'accessories'];

    public const STATUSES = ['active', 'draft', 'archived'];

    public const SIZES = ['XS', 'S', 'M', 'L', 'XL', 'XXL'];

    public function index(): Response
    {
        return Inertia::render('Admin/Catalog', [
            'products' => Product::withCount('variants')->latest()->paginate(20),
            'categories' => self::CATEGORIES,
            'statuses' => self::STATUSES,
            'sizes' => self::SIZES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateProduct($request);
        // The first variant inherits the product price unless one is given.
        $request->merge(['price' => $request->input('price', $request->input('base_price'))]);
        $variant = $this->validateVariant($request, null, null);

        $product = DB::transaction(function () use ($data, $variant) {
            $product = Product::create($this->productAttributes($data));

            $product->variants()->create($this->variantAttributes($product, $variant));

            return $product;
        });

        return redirect()
            ->route('admin.catalog.show', $product)
            ->with('success', 'Product and first variant created.');
    }

    public function show(Product $product): Response
    {
        return Inertia::render('Admin/CatalogProduct', [
            'product' => $product->load(['variants' => fn ($query) => $query->orderBy('size')->orderBy('color_name')]),
            'categories' => self::CATEGORIES,
            'statuses' => self::STATUSES,
            'sizes' => self::SIZES,
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $this->validateProduct($request, $product);

        $product->update($this->productAttributes($data, $product));

        return back()->with('success', 'Product updated.');
    }

    // Products are archived, never hard-deleted: order items reference their
    // variants with cascade deletes, so a real delete would erase history.
    public function archive(Product $product): RedirectResponse
    {
        $product->update(['status' => 'archived']);

        return redirect()
            ->route('admin.catalog.index')
            ->with('success', "{$product->title} archived. It no longer appears in the shop.");
    }

    public function storeVariant(Request $request, Product $product): RedirectResponse
    {
        $data = $this->validateVariant($request, $product, null);

        $product->variants()->create($this->variantAttributes($product, $data));

        return back()->with('success', 'Variant added.');
    }

    public function updateVariant(Request $request, Product $product, ProductVariant $variant): RedirectResponse
    {
        $this->assertVariantBelongsTo($product, $variant);

        $data = $this->validateVariant($request, $product, $variant);

        $variant->update($this->variantAttributes($product, $data, $variant));

        return back()->with('success', 'Variant updated.');
    }

    public function destroyVariant(Product $product, ProductVariant $variant): RedirectResponse
    {
        $this->assertVariantBelongsTo($product, $variant);

        if (OrderItem::where('product_variant_id', $variant->id)->exists()) {
            return back()->with(
                'error',
                'This variant appears in an order and cannot be deleted. Set its stock to 0 instead.',
            );
        }

        $variant->delete();

        return back()->with('success', 'Variant deleted.');
    }

    private function validateProduct(Request $request, ?Product $product = null): array
    {
        return $request->validate([
            'title' => [$product ? 'sometimes' : 'required', 'string', 'max:255'],
            'category' => [$product ? 'sometimes' : 'required', Rule::in(self::CATEGORIES)],
            'base_price' => [$product ? 'sometimes' : 'required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'subcategory' => ['nullable', 'string', 'max:255'],
            'material' => ['nullable', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:255'],
            'season' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(self::STATUSES)],
            'images' => ['nullable', 'array'],
            'images.*' => ['nullable', 'url', 'max:2048'],
        ]);
    }

    private function validateVariant(Request $request, ?Product $product, ?ProductVariant $variant): array
    {
        $size = $request->input('size', $variant?->size);
        $color = $request->input('color_name', $variant?->color_name);

        $unique = Rule::unique('product_variants')
            ->where(fn ($query) => $query
                ->where('product_id', $product?->id)
                ->where('color_name', $color));

        if ($variant) {
            $unique->ignore($variant->id);
        }

        return $request->validate([
            'size' => [$variant ? 'sometimes' : 'required', 'string', 'max:20', $unique],
            'color_name' => [$variant ? 'sometimes' : 'required', 'string', 'max:50'],
            'color_hex' => ['nullable', 'string', 'max:7'],
            'price' => [$variant ? 'sometimes' : 'required', 'numeric', 'min:0'],
            'stock' => [$variant ? 'sometimes' : 'required', 'integer', 'min:0'],
            'sku' => ['nullable', 'string', 'max:100'],
            'image' => ['nullable', 'url', 'max:2048'],
        ]);
    }

    private function productAttributes(array $data, ?Product $product = null): array
    {
        $attributes = [];

        foreach (['title', 'description', 'category', 'subcategory', 'base_price', 'material', 'brand', 'season', 'status'] as $key) {
            if (array_key_exists($key, $data)) {
                $attributes[$key] = $data[$key];
            }
        }

        if (array_key_exists('images', $data)) {
            $attributes['images'] = array_values(array_filter($data['images'] ?? []));
        }

        if (! $product) {
            $attributes['status'] ??= 'active';
            $attributes['slug'] = Str::slug($attributes['title']).'-'.Str::lower(Str::random(6));
        }

        return $attributes;
    }

    private function variantAttributes(Product $product, array $data, ?ProductVariant $variant = null): array
    {
        $attributes = [];

        foreach (['size', 'color_name', 'color_hex', 'price', 'stock', 'sku', 'image'] as $key) {
            if (array_key_exists($key, $data)) {
                $attributes[$key] = $data[$key];
            }
        }

        if (! $variant) {
            $attributes['stock'] ??= 0;
            $attributes['sku'] ??= Str::upper(Str::slug(
                "{$product->title}-{$attributes['size']}-{$attributes['color_name']}",
                '-',
            ));
        }

        return $attributes;
    }

    private function assertVariantBelongsTo(Product $product, ProductVariant $variant): void
    {
        abort_unless($variant->product_id === $product->id, 404);
    }
}
