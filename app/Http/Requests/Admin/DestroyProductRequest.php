<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * VALIDASI HAPUS UNIT PERMANEN (pemilik)
 *
 * Pemilik wajib mengetik kata "hapus" sebagai konfirmasi, supaya unit tidak
 * terhapus karena salah klik.
 */
class DestroyProductRequest extends FormRequest
{
    /** Kata yang harus diketik untuk mengonfirmasi penghapusan. */
    public const CONFIRMATION_WORD = 'hapus';

    /**
     * Rapikan ketikan: hapus spasi dan jadikan huruf kecil, jadi "Hapus " tetap diterima.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'confirmation' => Str::lower(trim((string) $this->input('confirmation'))),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'confirmation' => ['required', 'string', 'in:'.self::CONFIRMATION_WORD],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $message = 'Ketik "'.self::CONFIRMATION_WORD.'" untuk menghapus unit ini.';

        return [
            'confirmation.required' => $message,
            'confirmation.in' => $message,
        ];
    }
}
