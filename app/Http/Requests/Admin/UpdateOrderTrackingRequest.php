<?php

namespace App\Http\Requests\Admin;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateOrderTrackingRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'shipping_tracking_number' => ['required', 'string', 'max:100'],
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

            if ($order->fulfillment_method !== OrderType::Delivery) {
                $validator->errors()->add('shipping_tracking_number', 'Nomor resi hanya berlaku untuk pesanan ekspedisi.');

                return;
            }

            if ($order->payment_status !== OrderStatus::Paid || $order->wa_confirmed) {
                $validator->errors()->add('order', 'Pesanan ini tidak sedang menunggu pengiriman.');
            }
        });
    }
}
