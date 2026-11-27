<?php

use App\Http\Controllers\Admin\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProductController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Store Administrator Routes
|--------------------------------------------------------------------------
|
| Registered under the "admin" prefix and "admin." name prefix. There is no
| public registration; accounts are provisioned by AdminSeeder and sign in at
| /adminlogin (see routes/web.php).
|
*/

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
        Route::patch('{product:id}/status', [ProductController::class, 'updateStatus'])->name('status');
        Route::patch('{product:id}/archive', [ProductController::class, 'archive'])->name('archive');
        Route::delete('{product:id}', [ProductController::class, 'destroy'])->name('destroy');
    });
});
