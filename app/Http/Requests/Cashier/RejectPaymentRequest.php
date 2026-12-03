<?php

namespace App\Http\Requests\Cashier;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;

class RejectPaymentRequest extends FormRequest
{
    /**
     * Each order's form keeps its own errors.
     */
    public function prepareForValidation(): void
    {
        $order = $this->route('order');

        if ($order instanceof Order) {
            $this->errorBag = "reject-{$order->id}";
        }
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'proof_key' => ['required', 'string'],
            // The buyer reads this to know what to fix.
            'reason' => ['required', 'string', 'max:200'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['reason.required' => 'Tulis alasan penolakan agar pembeli tahu yang harus diperbaiki.'];
    }
}
