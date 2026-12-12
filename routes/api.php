<?php

use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DisputeController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API routes (JSON). Contract from PLAN.md §16. The API group is
| session-backed (see bootstrap/app.php) so guest carts work; Sanctum
| protects account and staff actions and falls back to the web guard.
|--------------------------------------------------------------------------
*/

Route::post('/stripe/webhook', [WebhookController::class, 'stripe'])->name('stripe.webhook');

// Cart: works for guests (session cart) and authenticated customers.
Route::get('/cart', [CartController::class, 'index']);
Route::post('/cart/items', [CartController::class, 'store'])->name('api.cart.add');
Route::patch('/cart/items/{item}', [CartController::class, 'update'])->name('api.cart.update');
Route::delete('/cart/items/{item}', [CartController::class, 'destroy'])->name('api.cart.remove');

// Checkout supports guest checkout (D16); the controller resolves the cart.
Route::post('/checkout', [CheckoutController::class, 'store'])->name('api.checkout');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/orders/{order}/chat', [ChatController::class, 'index'])->name('api.chat.index');
    Route::post('/orders/{order}/chat', [ChatController::class, 'store'])->name('api.chat.send');
    Route::post('/orders/{order}/disputes', [DisputeController::class, 'store'])->name('api.disputes.store');
    Route::patch('/disputes/{dispute}', [DisputeController::class, 'update'])->name('api.disputes.update');
});

Route::middleware(['auth:sanctum', 'role:seller|supervisor|developer'])->group(function () {
    Route::post('/admin/orders/{order}/fulfill', [AdminOrderController::class, 'fulfill'])->name('api.admin.fulfill');
    Route::post('/admin/orders/{order}/delivery', [AdminOrderController::class, 'updateDelivery'])->name('api.admin.delivery.update');
});

Route::middleware(['auth:sanctum', 'role:seller|developer'])->group(function () {
    Route::post('/admin/orders/{order}/paid', [AdminOrderController::class, 'markPaid'])->name('api.admin.paid');
});
