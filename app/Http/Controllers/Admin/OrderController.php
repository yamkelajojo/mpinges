<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Delivery;
use App\Models\Order;
use App\Services\Delivery\AdapterManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Admin/Orders', [
            'role' => $request->user()->role,
            'orders' => Order::with(['customer:id,name', 'delivery', 'payment'])->latest()->paginate(25),
        ]);
    }

    public function delivery(): Response
    {
        return Inertia::render('Admin/Delivery', [
            'deliveries' => Delivery::with('order.customer:id,name')->latest()->paginate(25),
        ]);
    }

    public function chat(): Response
    {
        return Inertia::render('Admin/Chat', [
            'orders' => Order::withCount('chatMessages')->whereHas('chatMessages')->latest()->get(),
        ]);
    }

    // Local/manual payment reconciliation for the seller (Stripe webhooks do
    // this automatically in production).
    public function markPaid(Request $request, Order $order, \App\Services\OrderService $orders): JsonResponse
    {
        $this->authorize('fulfill', $order);
        $orders->markPaid($order);

        return response()->json(['order' => $order->fresh()]);
    }

    // Seller/Supervisor fulfilment: move order to processing and create the
    // delivery handoff via the configured adapter (D5/D18/D20).
    public function fulfill(Request $request, Order $order): JsonResponse
    {
        $this->authorize('fulfill', $order);

        if (! in_array($order->status, ['paid', 'processing'], true)) {
            return response()->json(['error' => 'Order not ready for fulfilment.'], 422);
        }

        $order->update(['status' => 'processing']);
        $delivery = $order->delivery
            ?? app(AdapterManager::class)->adapter($order->delivery_adapter)->createShipment($order);

        $order->update(['pep_reference' => $delivery->reference]);

        return response()->json(['delivery' => $delivery], 200);
    }

    // Manual delivery tracking update (D5/D18): advance status or set a reference.
    public function updateDelivery(Request $request, Order $order): JsonResponse
    {
        $this->authorize('fulfill', $order);

        $delivery = $order->delivery;
        if (! $delivery) {
            abort(404, 'No delivery for this order.');
        }

        $data = $request->validate([
            'status' => 'sometimes|string',
            'reference' => 'sometimes|string',
        ]);

        if (isset($data['status']) && $data['status'] !== $delivery->status) {
            $delivery = app(AdapterManager::class)->adapter($delivery->adapter)->advance($delivery);
            $order->update(['status' => $delivery->status]);
        }

        if (isset($data['reference'])) {
            $delivery->update(['reference' => $data['reference']]);
            $order->update(['pep_reference' => $data['reference']]);
        }

        return response()->json(['delivery' => $delivery->fresh()], 200);
    }
}
