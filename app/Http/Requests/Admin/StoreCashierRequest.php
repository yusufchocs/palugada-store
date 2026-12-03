<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\ValidatesNewAccount;
use Illuminate\Foundation\Http\FormRequest;

class StoreCashierRequest extends FormRequest
{
    use ValidatesNewAccount;
}
