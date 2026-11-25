<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('products', [CatalogController::class, 'index'])->name('products.index');
Route::get('products/{product:slug}', [CatalogController::class, 'show'])->name('products.show');

// Only store administrators have accounts. The sign-in page is not linked from
// the storefront; the admin types its address.
Route::middleware('guest:admin')->group(function (): void {
    Route::get('adminlogin', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('adminlogin', [AuthenticatedSessionController::class, 'store'])->name('login.store');

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');
    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [NewPasswordController::class, 'store'])->name('password.update');
});
