<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\ValidatesNewAccount;
use Illuminate\Foundation\Http\FormRequest;

/**
 * VALIDASI FORMULIR BUAT AKUN KASIR (pemilik)
 *
 * Aturannya sama dengan pendaftaran pembeli, ada di trait ValidatesNewAccount.
 */
class StoreCashierRequest extends FormRequest
{
    use ValidatesNewAccount;
}
