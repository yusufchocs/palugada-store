<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * VALIDASI UNGGAH BUKTI PEMBAYARAN
 *
 * Isian:
 *  - method : QRIS atau TRANSFER
 *  - proof  : foto bukti (JPG/PNG/WebP, maksimal 5 MB)
 */
class SubmitPaymentRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.Product::maxPhotoKilobytes()],
        ];
    }

    /**
     * Pesan error berbahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        $limit = round(Product::maxPhotoKilobytes() / 1024, 1);
        $tooBig = "Foto terlalu besar. Ukuran maksimal {$limit} MB.";
        $wrongType = 'Bukti harus berupa foto atau tangkapan layar JPG, PNG, atau WebP.';

        return [
            'method.required' => 'Pilih cara pembayaran.',
            'proof.required' => 'Unggah bukti pembayaran.',
            'proof.uploaded' => $tooBig,
            'proof.max' => $tooBig,
            'proof.image' => $wrongType,
            'proof.mimes' => $wrongType,
        ];
    }
}
