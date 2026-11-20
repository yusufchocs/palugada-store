<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MidtransNotificationController;
use App\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('products', [CatalogController::class, 'index'])->name('products.index');
Route::get('products/{product:slug}', [CatalogController::class, 'show'])->name('products.show');

// The guard is named explicitly: with the bare "auth"/"guest" middleware an
// admin session satisfies these routes, because authenticating the admin guard
// also makes it the default guard for the rest of the request.
Route::middleware('guest:web')->group(function (): void {
    Route::get('register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('register', [RegisteredUserController::class, 'store'])->name('register.store');
});

// One login page serves customers and store administrators alike. It stays
// open while only an admin is signed in, so a customer can always log in.
Route::middleware('guest:web')->group(function (): void {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store'])->name('login.store');

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');
    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [NewPasswordController::class, 'store'])->name('password.update');
});

// Called by Midtrans' servers, which hold no session; the controller checks
// the notification signature instead. Exempt from CSRF in bootstrap/app.php.
Route::post('payments/midtrans/notification', MidtransNotificationController::class)
    ->name('payments.midtrans.notification');

Route::middleware('auth:web')->group(function (): void {
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::post('cart/{product:id}', [CartController::class, 'store'])->name('cart.store');
    Route::delete('cart', [CartController::class, 'destroy'])->name('cart.destroy');

    Route::get('checkout', [CheckoutController::class, 'show'])->name('checkout.show');

    Route::post('orders', [OrderController::class, 'store'])->name('orders.store');
    Route::get('orders/{order:id}', [OrderController::class, 'show'])->name('orders.show');
});
