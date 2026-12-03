<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * PENJAGA HALAMAN BERDASARKAN PERAN
 *
 * Dipakai di routes dengan nama pendek "role", setelah middleware "auth":
 *   ->middleware('role:OWNER')            hanya pemilik
 *   ->middleware('role:CASHIER,OWNER')    kasir dan pemilik
 *   ->middleware('role:BUYER')            hanya pembeli
 *
 * Kalau peran user tidak ada di daftar, permintaan dihentikan dengan 403 (Forbidden).
 */
class EnsureUserHasRole
{
    /**
     * @param  string  ...$roles  Daftar peran yang diizinkan, misalnya "CASHIER", "OWNER".
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        // Ubah teks peran menjadi enum: "OWNER" → UserRole::Owner.
        $allowedRoles = array_map(fn (string $role): UserRole => UserRole::from($role), $roles);

        abort_unless($user instanceof User && $user->hasRole(...$allowedRoles), 403);

        // Lolos: teruskan ke tahap berikutnya (middleware lain atau controller).
        return $next($request);
    }
}
