<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Support\PasswordBrokerResolver;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PasswordResetLinkController extends Controller
{
    /**
     * Show the "forgot password" screen.
     */
    public function create(): Response
    {
        return Inertia::render('auth/forgot-password');
    }

    /**
     * Email a reset link. The reply is the same whether or not the address is
     * registered, so this form cannot be used to probe for accounts.
     */
    public function store(ForgotPasswordRequest $request): RedirectResponse
    {
        $email = (string) $request->validated('email');

        PasswordBrokerResolver::forEmail($email)->sendResetLink(['email' => $email]);

        return back()->with(
            'status',
            'Jika email tersebut terdaftar, tautan untuk mengatur ulang password sudah kami kirim. Periksa kotak masuk Anda.',
        );
    }
}
