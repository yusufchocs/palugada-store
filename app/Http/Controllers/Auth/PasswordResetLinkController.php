<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;
use Inertia\Inertia;
use Inertia\Response;

/**
 * LUPA PASSWORD, LANGKAH 1: MINTA TAUTAN RESET
 *
 * URL:
 *  GET  /forgot-password → create : halaman isi email
 *  POST /forgot-password → store  : kirim email berisi tautan reset
 *
 * Langkah 2 (mengisi password baru) ada di NewPasswordController.
 */
class PasswordResetLinkController extends Controller
{
    /**
     * Tampilkan halaman lupa password.
     */
    public function create(): Response
    {
        return Inertia::render('auth/forgot-password');
    }

    /**
     * Kirim tautan reset ke email.
     *
     * Jawabannya selalu sama, baik email terdaftar maupun tidak. Dengan begitu
     * formulir ini tidak bisa dipakai untuk mengecek email siapa saja yang terdaftar.
     */
    public function store(ForgotPasswordRequest $request): RedirectResponse
    {
        $email = (string) $request->validated('email');

        Password::broker()->sendResetLink(['email' => $email]);

        return back()->with(
            'status',
            'Jika email tersebut terdaftar, tautan untuk mengatur ulang password sudah kami kirim. Periksa kotak masuk Anda.',
        );
    }
}
