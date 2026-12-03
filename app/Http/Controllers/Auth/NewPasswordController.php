<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * LUPA PASSWORD, LANGKAH 2: ISI PASSWORD BARU
 *
 * URL:
 *  GET  /reset-password/{token} → create : halaman isi password baru (dibuka dari email)
 *  POST /reset-password         → store  : simpan password baru
 */
class NewPasswordController extends Controller
{
    /**
     * Tampilkan halaman isi password baru.
     */
    public function create(Request $request, string $token): Response
    {
        return Inertia::render('auth/reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    /**
     * Simpan password baru, kalau token dari email masih berlaku.
     *
     * Laravel (Password::broker) yang memeriksa token. Kalau cocok, fungsi di
     * dalamnya dijalankan untuk menyimpan password dan mengganti token "ingat saya".
     *
     * @throws ValidationException
     */
    public function store(ResetPasswordRequest $request): RedirectResponse
    {
        /** @var array{token: string, email: string, password: string} $credentials */
        $credentials = $request->safe()->only(['token', 'email', 'password']);

        $status = Password::broker()->reset(
            $credentials,
            function (User $account, string $password): void {
                $account->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                Event::dispatch(new PasswordReset($account));
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => 'Tautan reset tidak valid atau sudah kedaluwarsa. Silakan minta tautan baru.',
            ]);
        }

        return redirect()
            ->route('login')
            ->with('status', 'Password berhasil diubah. Silakan masuk dengan password baru.');
    }
}
