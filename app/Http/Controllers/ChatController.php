<?php

namespace App\Http\Controllers;

use App\Events\ChatMessageSent;
use App\Models\ChatMessage;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    // Order chat thread (D7/D19). Only participants and staff can read/write.
    public function index(Request $request, Order $order): JsonResponse
    {
        $this->authorize('view', $order);

        return response()->json([
            'messages' => $order->chatMessages()
                ->with('sender:id,name,role')
                ->oldest()
                ->get()
                ->map(fn (ChatMessage $message) => [
                    'id' => $message->id,
                    'body' => $message->body,
                    'sender' => $message->sender?->name,
                    'sender_role' => $message->sender?->role,
                    'created_at' => $message->created_at,
                ]),
        ]);
    }

    // Send an encrypted message on an order (D7/D19). Authorization reuses
    // OrderPolicy::view so only participants and staff may post.
    public function store(Request $request, Order $order): JsonResponse
    {
        $this->authorize('view', $order);

        $data = $request->validate([
            'body' => 'required|string|max:5000',
        ]);

        $message = ChatMessage::create([
            'order_id' => $order->id,
            'sender_id' => $request->user()->id,
            'body' => $data['body'], // encrypts at rest via setBodyAttribute
        ]);

        ChatMessageSent::dispatch($message);

        return response()->json(['id' => $message->id], 201);
    }
}
