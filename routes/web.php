<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\Cashier\DashboardController as CashierDashboardController;
use App\Http\Controllers\Cashier\OrderController as CashierOrderController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderPaymentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| DAFTAR ALAMAT (ROUTE) WEB
|--------------------------------------------------------------------------
|
| Setiap baris: METODE + ALAMAT → Controller@method → nama route.
| Halaman pemilik (/admin/...) ada di routes/admin.php.
|
| Penjaga (middleware) yang dipakai:
|  guest            : hanya untuk yang BELUM login
|  auth             : wajib login
|  role:BUYER       : hanya pembeli
|  role:CASHIER,... : hanya peran yang disebut
|  throttle:6,1     : maksimal 6 permintaan per menit
|
*/

// ===== 1. PENGUNJUNG (tanpa login) ======================================

Route::get('/', HomeController::class)->name('home');

Route::get('products', [CatalogController::class, 'index'])->name('products.index');
Route::get('products/{product:slug}', [CatalogController::class, 'show'])->name('products.show');

// ===== 2. LOGIN, DAFTAR, LUPA PASSWORD (hanya yang belum login) =========
// Pembeli, kasir, dan pemilik login di halaman yang sama.

Route::middleware('guest')->group(function (): void {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store'])->name('login.store');

    // Hanya pembeli yang mendaftar sendiri.
    Route::get('register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('register', [RegisteredUserController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('register.store');

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');
    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [NewPasswordController::class, 'store'])->name('password.update');
});

// ===== 3. HALAMAN YANG WAJIB LOGIN ======================================

Route::middleware('auth')->group(function (): void {
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    // ----- 3a. PEMBELI: akun, keranjang, checkout, pesanan, bayar -------
    Route::middleware('role:BUYER')->group(function (): void {
        Route::get('akun', AccountController::class)->name('account');

        Route::get('keranjang', [CartController::class, 'index'])->name('cart.index');
        Route::post('keranjang/{product:id}', [CartController::class, 'store'])->name('cart.store');
        Route::delete('keranjang/{product}', [CartController::class, 'destroy'])
            ->whereNumber('product')
            ->name('cart.destroy');

        Route::get('checkout', [CheckoutController::class, 'create'])->name('checkout.create');
        Route::post('checkout', [CheckoutController::class, 'store'])->name('checkout.store');

        Route::get('pesanan/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::patch('pesanan/{order}/batal', [OrderController::class, 'cancel'])->name('orders.cancel');
        Route::post('pesanan/{order}/bukti', [OrderPaymentController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('orders.payment.store');
    });

    // ----- 3b. FILE BUKTI BAYAR -------------------------------------------
    // Bisa dibuka pembeli pemilik pesanan dan staf toko. Pengecekannya di controller.
    Route::get('pesanan/{order}/bukti', [OrderPaymentController::class, 'show'])->name('orders.payment.show');

    // ----- 3c. MEJA KASIR (kasir dan pemilik) -----------------------------
    Route::middleware('role:CASHIER,OWNER')->prefix('kasir')->name('cashier.')->group(function (): void {
        Route::get('/', CashierDashboardController::class)->name('dashboard');
        Route::patch('pesanan/{order}/batal', [CashierOrderController::class, 'cancel'])->name('orders.cancel');
        Route::patch('pesanan/{order}/terima', [CashierOrderController::class, 'approve'])->name('orders.approve');
        Route::patch('pesanan/{order}/tolak', [CashierOrderController::class, 'reject'])->name('orders.reject');
        Route::patch('pesanan/{order}/selesai', [CashierOrderController::class, 'complete'])->name('orders.complete');
    });
});

// Alamat lama halaman login, diarahkan ke /login.
Route::redirect('adminlogin', '/login');
