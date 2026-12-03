<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Auth\Concerns\RedirectsByRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * PENDAFTARAN AKUN PEMBELI
 *
 * URL:
 *  GET  /register → create : halaman daftar
 *  POST /register → store  : buat akun lalu langsung login
 *
 * Hanya pembeli yang bisa mendaftar sendiri. Akun kasir dibuat oleh pemilik.
 */
class RegisteredUserController extends Controller
{
    use RedirectsByRole;

    /**
     * Tampilkan halaman daftar.
     */
    public function create(): Response
    {
        return Inertia::render('auth/register');
    }

    /**
     * Buat akun pembeli dan langsung login.
     * Peran otomatis BUYER (nilai bawaan di model User), karena kolom role
     * tidak bisa diisi dari formulir.
     */
    public function store(RegisterRequest $request): RedirectResponse
    {
        $user = User::create($request->safe()->only(['name', 'email', 'phone', 'password']));

        Auth::login($user);

        $request->session()->regenerate();

        return redirect()->to($this->destination($request, $user));
    }
}
