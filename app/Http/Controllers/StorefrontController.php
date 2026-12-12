<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StorefrontController extends Controller
{
    public function home(): Response
    {
        return Inertia::render('Home', [
            'products' => Product::query()
                ->where('status', 'active')
                ->with(['variants' => fn ($q) => $q->where('stock', '>', 0)])
                ->latest()
                ->take(4)
                ->get(),
        ]);
    }

    public function shop(Request $request): Response
    {
        $products = Product::query()
            ->where('status', 'active')
            ->with('variants')
            ->when($request->string('category')->toString(), fn ($q, $category) => $q->where('category', $category))
            ->when($request->string('size')->toString(), fn ($q, $size) => $q->whereHas('variants', fn ($v) => $v->where('size', $size)))
            ->when($request->string('color')->toString(), fn ($q, $color) => $q->whereHas('variants', fn ($v) => $v->where('color_name', $color)))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('Shop', [
            'products' => $products,
            'filters' => $request->only('category', 'size', 'color'),
            'categories' => ['women', 'men', 'kids', 'unisex', 'accessories'],
        ]);
    }

    public function product(Product $product): Response
    {
        $product->load('variants');

        return Inertia::render('Product', [
            'product' => $product,
            'related' => Product::query()
                ->where('category', $product->category)
                ->whereKeyNot($product->id)
                ->where('status', 'active')
                ->with('variants')
                ->take(4)
                ->get(),
        ]);
    }

    public function cart(Request $request): Response
    {
        $cart = $this->currentCart($request);

        return Inertia::render('Cart', [
            'cart' => $cart?->load('items.variant.product'),
        ]);
    }

    public function checkout(Request $request): Response
    {
        $cart = $this->currentCart($request);

        return Inertia::render('Checkout', [
            'cart' => $cart?->load('items.variant.product'),
            'addresses' => $request->user()?->addresses ?? [],
            'paymentDriver' => app(\App\Services\Payments\GatewayManager::class)->defaultDriver(),
        ]);
    }

    private function currentCart(Request $request): ?Cart
    {
        if ($request->user()) {
            return Cart::with('items.variant.product')->where('user_id', $request->user()->id)->first();
        }

        return Cart::with('items.variant.product')
            ->where('session_id', $request->session()->getId())
            ->first();
    }
}
