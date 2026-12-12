<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dispute;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Admin/Dashboard', [
            'role' => $request->user()->role,
            'stats' => [
                'orders' => Order::count(),
                'pending' => Order::where('status', 'pending')->count(),
                'processing' => Order::where('status', 'processing')->count(),
                'products' => Product::count(),
                'open_disputes' => Dispute::where('status', 'open')->count(),
            ],
            'recentOrders' => Order::with('customer:id,name')->latest()->take(8)->get(),
        ]);
    }
}
