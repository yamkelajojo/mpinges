<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\ProductVariant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CheckoutController extends Controller
{
    // Streamlined checkout (D16): cart -> address -> order (pending) -> payment.
    // Stripe confirms asynchronously via the webhook, which marks the order paid.
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'address_id' => ['nullable', 'exists:addresses,id'],
            'line1' => ['required_without:address_id', 'string', 'max:255'],
            'line2' => ['nullable', 'string', 'max:255'],
            'city' => ['required_without:address_id', 'string', 'max:255'],
            'state' => ['nullable', 'string', 'max:255'],
            'postal' => ['nullable', 'string', 'max:32'],
            'country' => ['required_without:address_id', 'string', 'size:2'],
            'guest_email' => [$user ? 'nullable' : 'required', 'email', 'max:255'],
            'guest_name' => [$user ? 'nullable' : 'required', 'string', 'max:255'],
            'guest_phone' => ['nullable', 'string', 'max:32'],
        ]);

        $cart = $this->cart($request)->load('items.variant');

        if ($cart->items->isEmpty()) {
            abort(422, 'Cart is empty.');
        }

        $order = DB::transaction(function () use ($cart, $user, $data) {
            $subtotal = $cart->items->sum(fn ($item) => $item->quantity * (float) $item->unit_price);
            $shipping = $subtotal >= 1000 ? 0.0 : 99.0;

            $address = isset($data['address_id'])
                ? Address::findOrFail($data['address_id'])
                : Address::create([
                    'user_id' => $user?->id,
                    'line1' => $data['line1'],
                    'line2' => $data['line2'] ?? null,
                    'city' => $data['city'],
                    'state' => $data['state'] ?? null,
                    'postal' => $data['postal'] ?? null,
                    'country' => $data['country'],
                ]);

            $order = Order::create([
                'customer_id' => $user?->id,
                'address_id' => $address->id,
                'guest_email' => $user ? null : $data['guest_email'],
                'guest_name' => $user ? null : $data['guest_name'],
                'guest_phone' => $data['guest_phone'] ?? null,
                'subtotal' => $subtotal,
                'shipping' => $shipping,
                'total' => $subtotal + $shipping,
                'status' => 'pending',
                'delivery_adapter' => config('delivery.default', 'mock'),
            ]);

            foreach ($cart->items as $item) {
                $variant = ProductVariant::lockForUpdate()->findOrFail($item->product_variant_id);

                if ($variant->stock < $item->quantity) {
                    abort(422, "Not enough stock for {$variant->sku}.");
                }

                $variant->decrement('stock', $item->quantity);

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_variant_id' => $item->product_variant_id,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                ]);
            }

            Payment::create([
                'order_id' => $order->id,
                'amount' => $order->total,
                'status' => 'pending',
                'method' => 'card',
            ]);

            $cart->items()->delete();
            $cart->delete();

            return $order;
        });

        $checkoutUrl = $this->stripeCheckoutUrl($order);

        if ($request->expectsJson()) {
            return response()->json([
                'order_id' => $order->id,
                'status' => $order->status,
                'subtotal' => $order->subtotal,
                'shipping' => $order->shipping,
                'total' => $order->total,
                'checkout_url' => $checkoutUrl,
            ], 201);
        }

        session(['last_order_id' => $order->id]);

        if ($checkoutUrl) {
            return redirect()->away($checkoutUrl);
        }

        return redirect()->route('checkout.success', $order);
    }

    public function success(Request $request, Order $order): Response
    {
        $allowed = ($request->user() && $request->user()->id === $order->customer_id)
            || $request->session()->get('last_order_id') === $order->id;

        abort_unless($allowed, 403);

        $order->load(['items.variant.product', 'address', 'payment', 'delivery']);

        return Inertia::render('CheckoutSuccess', [
            'order' => $order,
        ]);
    }

    private function cart(Request $request): Cart
    {
        if ($request->user()) {
            return Cart::where('user_id', $request->user()->id)->firstOrFail();
        }

        return Cart::where('session_id', $request->session()->getId())->firstOrFail();
    }

    private function stripeCheckoutUrl(Order $order): ?string
    {
        $secret = config('services.stripe.secret');

        if (! $secret || ! class_exists(\Stripe\Checkout\Session::class)) {
            return null;
        }

        \Stripe\Stripe::setApiKey($secret);

        $session = \Stripe\Checkout\Session::create([
            'mode' => 'payment',
            'success_url' => route('checkout.success', $order).'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('checkout'),
            'customer_email' => $order->guest_email ?: $order->customer?->email,
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => 'zar',
                    'unit_amount' => (int) round($order->total * 100),
                    'product_data' => ['name' => "Mpinge order #{$order->id}"],
                ],
            ]],
            'metadata' => ['order_id' => (string) $order->id],
        ]);

        $order->payment?->update(['stripe_id' => $session->id]);

        return $session->url;
    }
}
