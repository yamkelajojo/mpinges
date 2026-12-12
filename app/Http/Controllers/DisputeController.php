<?php

namespace App\Http\Controllers;

use App\Models\Dispute;
use App\Models\Order;
use App\Services\Disputes\DisputeService;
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

    // Seller/developer moves open -> review -> resolved (D21). Refunds and
    // partial refunds actually call the payment gateway.
    public function update(Request $request, Dispute $dispute, DisputeService $disputes): JsonResponse
    {
        $this->authorize('resolve', $dispute);

        $data = $request->validate([
            'status' => ['required', 'in:review,resolved'],
            'resolution' => ['nullable', 'in:refund,partial,reject', 'required_if:status,resolved'],
            'refund_amount' => ['nullable', 'numeric', 'min:0.01', 'required_if:resolution,partial'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($data['status'] === 'review') {
            $dispute = $disputes->review($dispute, $data['note'] ?? null);
        } else {
            $dispute = $disputes->resolve(
                $dispute,
                $request->user(),
                $data['resolution'],
                isset($data['refund_amount']) ? (float) $data['refund_amount'] : null,
                $data['note'] ?? null,
            );
        }

        return response()->json([
            'dispute' => $dispute->load('order.payment', 'resolvedBy:id,name'),
        ]);
    }
}
