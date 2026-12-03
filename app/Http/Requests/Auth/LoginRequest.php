<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * VALIDASI DAN PROSES LOGIN
 *
 * Selain memeriksa isian, kelas ini juga membatasi percobaan login:
 * setelah 5 kali salah dengan email + alamat IP yang sama, login dikunci
 * selama 60 detik. Ini mencegah orang menebak password terus-menerus.
 */
class LoginRequest extends FormRequest
{
    /** Jumlah percobaan salah sebelum login dikunci. */
    private const MAX_ATTEMPTS = 5;

    /** Lama login dikunci, dalam detik. */
    private const DECAY_SECONDS = 60;

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Coba login dengan email dan password dari formulir.
     *
     * Alur:
     *  1. Tolak kalau sudah terlalu banyak percobaan salah.
     *  2. Cocokkan email + password, dan akun harus aktif (is_active = true).
     *     Akun nonaktif mendapat jawaban yang sama dengan password salah.
     *  3. Kalau gagal: catat satu percobaan salah, lalu tampilkan error.
     *  4. Kalau berhasil: hapus catatan percobaan salah.
     *
     * @throws ValidationException
     */
    public function authenticate(): User
    {
        $this->ensureIsNotRateLimited();

        $credentials = [
            'email' => Str::lower(trim((string) $this->string('email'))),
            'password' => (string) $this->string('password'),
            'is_active' => true,
        ];

        if (! Auth::attempt($credentials, $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey(), self::DECAY_SECONDS);

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());

        /** @var User $user */
        $user = Auth::user();

        return $user;
    }

    /**
     * Hentikan login kalau percobaan salah sudah mencapai batas.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_ATTEMPTS)) {
            return;
        }

        Event::dispatch(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => __('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Kunci penghitung percobaan: gabungan email dan alamat IP.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower((string) $this->string('email')).'|'.$this->ip());
    }
}
