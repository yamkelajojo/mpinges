<?php

namespace App\Providers;

use App\Events\OrderStatusChanged;
use App\Listeners\CreateOrderNotifications;
use App\Models\Dispute;
use App\Models\Order;
use App\Policies\DisputePolicy;
use App\Policies\OrderPolicy;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Event::listen(OrderStatusChanged::class, CreateOrderNotifications::class);

        Gate::policy(Order::class, OrderPolicy::class);
        Gate::policy(Dispute::class, DisputePolicy::class);
    }
}
