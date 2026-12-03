<?php

namespace App\Http\Requests\Cashier;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;

/**
 * VALIDASI TOLAK BUKTI BAYAR (kasir)
 *
 * Isian:
 *  - proof_key : sidik bukti yang dilihat kasir (lihat Order::proofKey())
 *  - reason    : alasan penolakan, dibaca pembeli supaya tahu yang harus diperbaiki
 */
class RejectPaymentRequest extends FormRequest
{
    /**
     * Setiap pesanan punya formulir tolak sendiri di Meja Kasir. Error disimpan
     * terpisah per pesanan ("reject-{id}"), supaya tidak muncul di pesanan lain.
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
