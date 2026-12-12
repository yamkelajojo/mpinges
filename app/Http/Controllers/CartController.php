<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    // Add a variant to the current cart (D15/D16). Guests get a session cart.
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_variant_id' => 'required|exists:product_variants,id',
            'quantity' => 'sometimes|integer|min:1|max:99',
        ]);

        $variant = ProductVariant::findOrFail($data['product_variant_id']);
        $quantity = $data['quantity'] ?? 1;

        if (! $variant->isInStock() || $variant->stock < $quantity) {
            return response()->json(['error' => 'That variant does not have enough stock.'], 422);
        }

        $cart = $this->cart($request);
        $item = $cart->items()->firstOrNew(['product_variant_id' => $variant->id]);
        $item->quantity = min(99, ($item->quantity ?? 0) + $quantity);
        $item->unit_price = $variant->price;
        $item->save();

        return response()->json(['cart_item' => $item->load('variant.product')], 201);
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'cart' => $this->cart($request)->load('items.variant.product'),
        ]);
    }

    public function update(Request $request, CartItem $item): JsonResponse
    {
        $this->authorizeItem($request, $item);

        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $item->update(['quantity' => $data['quantity']]);

        return response()->json(['cart_item' => $item->fresh()->load('variant.product')]);
    }

    public function destroy(Request $request, CartItem $item): JsonResponse
    {
        $this->authorizeItem($request, $item);
        $item->delete();

        return response()->json(['deleted' => true]);
    }

    private function cart(Request $request): Cart
    {
        if ($request->user()) {
            return Cart::firstOrCreate(['user_id' => $request->user()->id]);
        }

        return Cart::firstOrCreate(['session_id' => $request->session()->getId()]);
    }

    private function authorizeItem(Request $request, CartItem $item): void
    {
        $cart = $this->cart($request);
        abort_unless($item->cart_id === $cart->id, 403);
    }
}
