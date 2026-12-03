<?php

use App\Http\Controllers\Admin\CashierController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\SalesReportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| DAFTAR ALAMAT (ROUTE) HALAMAN PEMILIK
|--------------------------------------------------------------------------
|
| File ini didaftarkan di bootstrap/app.php dengan awalan:
|  - alamat : /admin/...
|  - nama   : admin....
| Jadi 'dashboard' di bawah berarti /admin/dashboard dengan nama admin.dashboard.
|
| Semua halaman di sini wajib login (auth) dan hanya untuk pemilik (role:OWNER).
|
*/

Route::middleware(['auth', 'role:OWNER'])->group(function (): void {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('reports', SalesReportController::class)->name('reports.index');

    // Akun kasir: /admin/cashiers/...
    Route::name('cashiers.')->prefix('cashiers')->group(function (): void {
        Route::get('/', [CashierController::class, 'index'])->name('index');
        Route::post('/', [CashierController::class, 'store'])->name('store');
        Route::patch('{cashier}/active', [CashierController::class, 'toggleActive'])->name('active');
        Route::patch('{cashier}/password', [CashierController::class, 'updatePassword'])->name('password');
    });

    // Unit HP: /admin/products/...
    // Ubah unit memakai POST (bukan PATCH) karena formulirnya mengirim file foto.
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
