<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Auth\Concerns\RedirectsByRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * LOGIN DAN LOGOUT (semua peran memakai halaman yang sama)
 *
 * URL:
 *  GET  /login  → create  : halaman login
 *  POST /login  → store   : proses login
 *  POST /logout → destroy : keluar
 */
class AuthenticatedSessionController extends Controller
{
    use RedirectsByRole;

    /**
     * Tampilkan halaman login.
     */
    public function create(): Response
    {
        return Inertia::render('auth/login');
    }

    /**
     * Proses login.
     *
     * Alur:
     *  1. LoginRequest memeriksa email + password (dan membatasi percobaan).
     *  2. Buat ulang ID sesi, supaya ID sesi lama tidak bisa dibajak.
     *  3. Arahkan ke halaman sesuai peran (pembeli → /akun, kasir → /kasir,
     *     pemilik → /admin/dashboard).
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $user = $request->authenticate();

        $request->session()->regenerate();

        return redirect()->to($this->destination($request, $user));
    }

    /**
     * Keluar: hapus sesi dan buat token CSRF baru.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
