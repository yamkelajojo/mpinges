<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Account/Orders', [
            'orders' => Order::query()
                ->where('customer_id', $request->user()->id)
                ->withCount('items')
                ->latest()
                ->get(),
        ]);
    }

    public function show(Request $request, Order $order): Response
    {
        $this->authorize('view', $order);

        $order->load(['items.variant.product', 'address', 'delivery', 'payment', 'disputes']);

        return Inertia::render('Account/Order', [
            'order' => $order,
            'chatMessages' => $order->chatMessages()
                ->with('sender:id,name,role')
                ->oldest()
                ->get()
                ->map(fn ($message) => [
                    'id' => $message->id,
                    'body' => $message->body,
                    'sender' => $message->sender?->name,
                    'sender_role' => $message->sender?->role,
                    'created_at' => $message->created_at,
                ]),
        ]);
    }
}
