<?php

namespace App\Http\Controllers;

use App\Models\Dispute;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DisputeController extends Controller
{
    // Customer opens a dispute on their own order (D21).
    public function store(Request $request, Order $order): JsonResponse
    {
        $this->authorize('create', $order);

        $data = $request->validate([
            'reason' => 'required|string|max:255',
            'note' => 'nullable|string',
        ]);

        $dispute = Dispute::create([
            'order_id' => $order->id,
            'customer_id' => $order->customer_id,
            'reason' => $data['reason'],
            'note' => $data['note'] ?? null,
            'status' => 'open',
        ]);

        return response()->json(['dispute' => $dispute], 201);
    }

    // Seller/developer moves open -> review -> resolved with a resolution (D21).
    public function update(Request $request, Dispute $dispute): JsonResponse
    {
        $this->authorize('resolve', $dispute);

        $data = $request->validate([
            'status' => ['required', 'in:review,resolved'],
            'resolution' => ['nullable', 'in:refund,partial,reject'],
            'note' => ['nullable', 'string'],
        ]);

        if ($data['status'] === 'resolved' && empty($data['resolution'])) {
            return response()->json(['error' => 'A resolution is required to resolve a dispute.'], 422);
        }

        $dispute->update($data);

        return response()->json(['dispute' => $dispute->fresh()]);
    }
}
