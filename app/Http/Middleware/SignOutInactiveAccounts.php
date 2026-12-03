<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * KELUARKAN AKUN YANG DINONAKTIFKAN
 *
 * Berjalan di SETIAP halaman (didaftarkan di bootstrap/app.php).
 *
 * Kalau pemilik menonaktifkan akun kasir, kasir itu langsung dikeluarkan pada
 * halaman berikutnya yang ia buka, walaupun ia sedang login.
 */
class SignOutInactiveAccounts
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && ! $user->is_active) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->with('status', 'Akun Anda dinonaktifkan. Hubungi pemilik toko.');
        }

        return $next($request);
    }
}
