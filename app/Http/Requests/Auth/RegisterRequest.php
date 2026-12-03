<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\Concerns\ValidatesNewAccount;
use Illuminate\Foundation\Http\FormRequest;

/**
 * VALIDASI FORMULIR DAFTAR PEMBELI
 *
 * Aturannya (nama, email, nomor WhatsApp, password) ada di trait ValidatesNewAccount.
 */
class RegisterRequest extends FormRequest
{
    use ValidatesNewAccount;
}
