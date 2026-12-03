<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * VALIDASI GANTI PASSWORD KASIR (pemilik)
 */
class UpdateCashierPasswordRequest extends FormRequest
{
    /**
     * Setiap kasir punya formulirnya sendiri di satu halaman. Error disimpan
     * terpisah per kasir ("password-{id}"), supaya pesan error tidak muncul
     * di formulir kasir lain.
     */
    public function prepareForValidation(): void
    {
        $cashier = $this->route('cashier');

        if ($cashier instanceof User) {
            $this->errorBag = "password-{$cashier->id}";
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }
}
