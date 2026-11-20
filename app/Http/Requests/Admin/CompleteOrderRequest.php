<?php

namespace App\Http\Requests\Admin;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CompleteOrderRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Order $order */
        $order = $this->route('order');

        return [
            'verification_code' => [
                Rule::requiredIf($order->fulfillment_method === OrderType::StorePickup),
                'nullable',
                'string',
                'max:20',
            ],
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            /** @var Order $order */
            $order = $this->route('order');

            if ($order->payment_status !== OrderStatus::Paid || $order->wa_confirmed) {
                $validator->errors()->add('order', 'Pesanan ini tidak sedang menunggu serah terima.');

                return;
            }

            if ($order->fulfillment_method === OrderType::StorePickup) {
                $submitted = Str::upper(trim((string) $this->string('verification_code')));
                $expected = Str::upper(trim((string) $order->pickup_verification_code));

                if ($submitted === '' || $submitted !== $expected) {
                    $validator->errors()->add('verification_code', 'Kode booking tidak sesuai.');
                }

                return;
            }

            if (blank($order->shipping_tracking_number)) {
                $validator->errors()->add('order', 'Isi nomor resi sebelum menyelesaikan transaksi.');
            }
        });
    }
}
