<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Order;
use Illuminate\Auth\Access\HandlesAuthorization;

class OrderPolicy
{
    use HandlesAuthorization;

    // Customer sees their own; staff (seller/supervisor/developer) see all.
    public function view(User $user, Order $order): bool
    {
        return $user->id === $order->customer_id
            || in_array($user->role, ['seller', 'supervisor', 'developer'], true);
    }

    // Only the customer who owns the order may open a dispute on it.
    public function create(User $user, Order $order): bool
    {
        return $user->role === 'customer' && $user->id === $order->customer_id;
    }

    // Fulfilment is staff-only (D20): seller/supervisor/developer.
    public function fulfill(User $user): bool
    {
        return in_array($user->role, ['seller', 'supervisor', 'developer'], true);
    }
}
