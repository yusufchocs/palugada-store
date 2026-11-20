<?php

use App\Http\Controllers\Admin\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ProductController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Store Administrator Routes
|--------------------------------------------------------------------------
|
| Registered under the "admin" prefix and "admin." name prefix. There is no
| public registration here; accounts are provisioned by AdminSeeder and sign
| in on the shared login page (see routes/web.php).
|
*/

Route::redirect('login', '/login');

Route::middleware('auth:admin')->group(function (): void {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::name('products.')->prefix('products')->group(function (): void {
        Route::get('/', [ProductController::class, 'index'])->name('index');
        Route::get('create', [ProductController::class, 'create'])->name('create');
        Route::post('/', [ProductController::class, 'store'])->name('store');
        Route::get('{product:id}/edit', [ProductController::class, 'edit'])->name('edit');
        Route::post('{product:id}', [ProductController::class, 'update'])->name('update');
        Route::patch('{product:id}/featured', [ProductController::class, 'toggleFeatured'])->name('featured');
        Route::delete('{product:id}', [ProductController::class, 'destroy'])->name('destroy');
    });

    Route::name('orders.')->prefix('orders')->group(function (): void {
        Route::get('/', [OrderController::class, 'index'])->name('index');
        Route::get('{order:id}', [OrderController::class, 'show'])->name('show');
        Route::patch('{order:id}/tracking', [OrderController::class, 'updateTracking'])->name('tracking');
        Route::post('{order:id}/complete', [OrderController::class, 'complete'])->name('complete');
        Route::delete('{order:id}', [OrderController::class, 'destroy'])->name('destroy');
    });
});
