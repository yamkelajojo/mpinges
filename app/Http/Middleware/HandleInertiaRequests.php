<?php

namespace App\Http\Middleware;

use App\Models\Cart;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Shared props for every Inertia page (D15 persistent layout).
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $cartCount = 0;

        if ($user) {
            $cart = Cart::with('items')->where('user_id', $user->id)->first();
            $cartCount = $cart?->items->sum('quantity') ?? 0;
        } elseif ($request->hasSession()) {
            $cart = Cart::with('items')->where('session_id', $request->session()->getId())->first();
            $cartCount = $cart?->items->sum('quantity') ?? 0;
        }

        return array_merge(parent::share($request), [
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                ] : null,
            ],
            'cartCount' => $cartCount,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ]);
    }
}
