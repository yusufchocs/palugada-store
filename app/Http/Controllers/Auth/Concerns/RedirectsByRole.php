<?php

namespace App\Http\Controllers\Auth\Concerns;

use App\Models\User;
use Illuminate\Http\Request;

/**
 * TUJUAN SETELAH LOGIN ATAU DAFTAR
 *
 * Dipakai oleh controller login (AuthenticatedSessionController) dan
 * controller daftar (RegisteredUserController).
 */
trait RedirectsByRole
{
    /**
     * Ke mana user diarahkan setelah login.
     *
     * Kalau sebelumnya user mencoba membuka halaman tertentu (misalnya
     * /keranjang) lalu diminta login, ia dikembalikan ke halaman itu, asalkan
     * perannya boleh membukanya. Kalau tidak, ia diarahkan ke halaman utama
     * perannya (lihat UserRole::homeRoute()).
     */
    private function destination(Request $request, User $user): string
    {
        $intended = $request->session()->pull('url.intended');

        if (is_string($intended) && $user->role->mayOpen((string) parse_url($intended, PHP_URL_PATH))) {
            return $intended;
        }

        return route($user->role->homeRoute());
    }
}
