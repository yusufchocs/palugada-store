<?php

namespace App\Http\Requests\Concerns;

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * ATURAN BERSAMA FORMULIR AKUN BARU
 *
 * Dipakai oleh dua formulir:
 *  - RegisterRequest     : pembeli mendaftar sendiri
 *  - StoreCashierRequest : pemilik membuat akun kasir
 *
 * Peran (role) dan status aktif TIDAK pernah dibaca dari formulir.
 */
trait ValidatesNewAccount
{
    /**
     * Rapikan email sebelum diperiksa: hapus spasi dan jadikan huruf kecil,
     * supaya "Budi@Mail.com " dan "budi@mail.com" dianggap sama.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique(User::class, 'email')],
            // 9-15 angka, boleh diawali "+".
            'phone' => ['required', 'string', 'regex:/^\+?[0-9]{9,15}$/'],
            // Aturan kekuatan password diatur di AppServiceProvider.
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }

    /**
     * Nama isian yang muncul di pesan error.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['name' => 'nama', 'phone' => 'nomor WhatsApp'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'Email ini sudah terdaftar.',
            'phone.regex' => 'Isi nomor WhatsApp dengan 9 sampai 15 angka, tanpa spasi atau tanda hubung.',
        ];
    }
}
