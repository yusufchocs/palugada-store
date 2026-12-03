<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    /**
     * Only the total the buyer saw is read; what is ordered and what it costs
     * come from the database.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return ['total' => ['required', 'integer', 'min:0']];
    }
}
