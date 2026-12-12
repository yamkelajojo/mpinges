<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Services\Geocoding\GeocoderManager;
use App\Services\OrderService;
use App\Services\Payments\GatewayManager;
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
    public function store(Request $request, GatewayManager $gateways, GeocoderManager $geocoders): JsonResponse|RedirectResponse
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

        $order = DB::transaction(function () use ($cart, $user, $data, $geocoders) {
            $subtotal = $cart->items->sum(fn ($item) => $item->quantity * (float) $item->unit_price);
            $shipping = $subtotal >= 1000 ? 0.0 : 99.0;

            if (isset($data['address_id'])) {
                $address = Address::findOrFail($data['address_id']);

                // Old saved addresses may predate geocoding.
                if ($address->lat === null || $address->lng === null) {
                    $coords = $geocoders->coordinatesFor(
                        $address->line1, $address->city, $address->state, $address->postal, $address->country,
                    );
                    if ($coords) {
                        $address->update($coords->toArray());
                    }
                }
            } else {
                $coords = $geocoders->coordinatesFor(
                    $data['line1'], $data['city'], $data['state'] ?? null, $data['postal'] ?? null, $data['country'],
                );

                $address = Address::create([
                    'user_id' => $user?->id,
                    'line1' => $data['line1'],
                    'line2' => $data['line2'] ?? null,
                    'city' => $data['city'],
                    'state' => $data['state'] ?? null,
                    'postal' => $data['postal'] ?? null,
                    'country' => $data['country'],
                    'lat' => $coords?->lat,
                    'lng' => $coords?->lng,
                ]);
            }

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

        // Stripe when configured, otherwise the local mock gateway. Both
        // return a hosted-checkout URL; the mock one completes payment on this
        // machine so the order/refund lifecycle is fully exercisable offline.
        $session = $gateways->gateway()->createCheckout($order);
        $order->payment?->update(['stripe_id' => $session->reference]);

        session(['last_order_id' => $order->id]);

        if ($request->expectsJson()) {
            return response()->json([
                'order_id' => $order->id,
                'status' => $order->status,
                'subtotal' => $order->subtotal,
                'shipping' => $order->shipping,
                'total' => $order->total,
                'checkout_url' => $session->url,
                'payment_provider' => $session->provider,
            ], 201);
        }

        return redirect()->away($session->url);
    }

    // Mock Stripe checkout: only reachable in mock mode, and only for the
    // customer who owns the order or the session that just created it.
    public function mockPay(Request $request, Order $order, OrderService $orders, GatewayManager $gateways): RedirectResponse
    {
        abort_unless($gateways->isMock(), 404);

        $allowed = ($request->user() && $request->user()->id === $order->customer_id)
            || $request->session()->get('last_order_id') === $order->id;

        abort_unless($allowed, 403);

        if ($order->status === 'pending') {
            $orders->markPaid($order);
        }

        $order->payment?->update(['status' => 'paid']);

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

}
