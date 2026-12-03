<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * VALIDASI TOMBOL "BUAT PESANAN"
 *
 * Dari browser hanya "total" yang dibaca, sebagai bukti harga yang dilihat
 * pembeli. Unit apa yang dipesan dan berapa harganya SELALU diambil dari
 * database, jadi pembeli tidak bisa mengubah harga lewat browser.
 */
class CheckoutRequest extends FormRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return ['total' => ['required', 'integer', 'min:0']];
    }
}
