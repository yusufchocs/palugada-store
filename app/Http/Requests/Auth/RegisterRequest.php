<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\Concerns\ValidatesNewAccount;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    use ValidatesNewAccount;
}
