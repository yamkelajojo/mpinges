<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Order;
use Illuminate\Auth\Access\HandlesAuthorization;

class ChatMessagePolicy
{
    use HandlesAuthorization;

    // Participants (customer) and staff can view/send chat on an order (D19).
    public function view(User $user, Order $order): bool
    {
        return $user->id === $order->customer_id
            || in_array($user->role, ['seller', 'supervisor', 'developer'], true);
    }

    public function create(User $user, Order $order): bool
    {
        return $user->id === $order->customer_id
            || in_array($user->role, ['seller', 'supervisor', 'developer'], true);
    }
}
