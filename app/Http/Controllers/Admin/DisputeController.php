<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dispute;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DisputeController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Admin/Disputes', [
            'role' => $request->user()->role,
            'disputes' => Dispute::query()
                ->with([
                    'order.customer:id,name',
                    'order.payment',
                    'customer:id,name',
                    'resolvedBy:id,name',
                ])
                ->latest()
                ->paginate(25),
        ]);
    }
}
