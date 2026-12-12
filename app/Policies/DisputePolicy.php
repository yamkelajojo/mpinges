<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Dispute;
use App\Models\Order;
use Illuminate\Auth\Access\HandlesAuthorization;

class DisputePolicy
{
    use HandlesAuthorization;

    public function create(User $user, Order $order): bool
    {
        return $user->id === $order->customer_id;
    }

    public function view(User $user, Dispute $dispute): bool
    {
        return $user->id === $dispute->customer_id
            || in_array($user->role, ['seller', 'supervisor', 'developer'], true);
    }

    // Resolving disputes is seller/developer only (D20).
    public function resolve(User $user): bool
    {
        return in_array($user->role, ['seller', 'developer'], true);
    }
}
