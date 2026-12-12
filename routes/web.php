<?php

use App\Http\Controllers\Account\OrderController as AccountOrderController;
use App\Http\Controllers\AddressController;
use App\Http\Controllers\Admin\CatalogController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DisputeController as AdminDisputeController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\StorefrontController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Storefront (Inertia) routes — D15 Shopify-like flow.
|--------------------------------------------------------------------------
*/

Route::get('/', [StorefrontController::class, 'home'])->name('home');
Route::get('/shop', [StorefrontController::class, 'shop'])->name('shop');
Route::get('/product/{product:slug}', [StorefrontController::class, 'product'])->name('product.show');
Route::get('/cart', [StorefrontController::class, 'cart'])->name('cart');
Route::get('/checkout', [StorefrontController::class, 'checkout'])->name('checkout');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
Route::get('/checkout/success/{order}', [CheckoutController::class, 'success'])->name('checkout.success');
Route::get('/checkout/mock/{order}', [CheckoutController::class, 'mockPay'])->name('checkout.mock');

/*
|--------------------------------------------------------------------------
| Authentication (Breeze-style, Inertia)
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store']);
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Customer account
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    Route::get('/account/orders', [AccountOrderController::class, 'index'])->name('orders.index');
    Route::get('/account/orders/{order}', [AccountOrderController::class, 'show'])->name('orders.show');

    Route::post('/account/addresses', [AddressController::class, 'store'])->name('addresses.store');
    Route::patch('/account/addresses/{address}', [AddressController::class, 'update'])->name('addresses.update');
    Route::delete('/account/addresses/{address}', [AddressController::class, 'destroy'])->name('addresses.destroy');

    Route::get('/account/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/account/notifications/{notification}/read', [NotificationController::class, 'markRead'])
        ->name('notifications.read');
});

/*
|--------------------------------------------------------------------------
| Admin / Supervisor (role-scoped) — D20. Access enforced server-side.
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:seller|supervisor|developer'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::get('/delivery', [AdminOrderController::class, 'delivery'])->name('delivery.index');
    Route::get('/chat', [AdminOrderController::class, 'chat'])->name('chat.index');
    Route::get('/disputes', [AdminDisputeController::class, 'index'])->name('disputes.index');

    // Seller/developer-only surfaces (supervisor is blocked here).
    Route::middleware('role:seller|developer')->group(function () {
        Route::get('/catalog', [CatalogController::class, 'index'])->name('catalog.index');
        Route::post('/catalog', [CatalogController::class, 'store'])->name('catalog.store');
        Route::get('/catalog/{product}', [CatalogController::class, 'show'])->name('catalog.show');
        Route::patch('/catalog/{product}', [CatalogController::class, 'update'])->name('catalog.update');
        Route::delete('/catalog/{product}', [CatalogController::class, 'archive'])->name('catalog.destroy');
        Route::post('/catalog/{product}/variants', [CatalogController::class, 'storeVariant'])->name('catalog.variants.store');
        Route::patch('/catalog/{product}/variants/{variant}', [CatalogController::class, 'updateVariant'])->name('catalog.variants.update');
        Route::delete('/catalog/{product}/variants/{variant}', [CatalogController::class, 'destroyVariant'])->name('catalog.variants.destroy');

        Route::get('/payouts', fn () => Inertia::render('Admin/Placeholder', ['section' => 'Payouts']))->name('payouts');
        Route::get('/settings', fn () => Inertia::render('Admin/Placeholder', ['section' => 'Settings']))->name('settings');
        Route::get('/staff', fn () => Inertia::render('Admin/Placeholder', ['section' => 'Staff']))->name('staff');
    });
});
