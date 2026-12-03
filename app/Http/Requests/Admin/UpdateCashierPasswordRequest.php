<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class UpdateCashierPasswordRequest extends FormRequest
{
    /**
     * Each cashier's form keeps its own errors.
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
