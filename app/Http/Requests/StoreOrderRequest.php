<?php

namespace App\Http\Requests;

use App\Enums\OrderType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $needsAddress = in_array($this->string('fulfillment_method')->value(), [OrderType::Delivery->value, 'shipping'], true)
            || in_array($this->string('order_type')->value(), [OrderType::Delivery->value, 'shipping'], true);

        return [
            'fulfillment_method' => ['nullable'],
            'order_type' => ['nullable'],
            'recipient_name' => ['nullable', 'string', 'max:100'],
            'recipient_phone' => ['nullable', 'string', 'max:30'],
            'delivery_address' => [Rule::requiredIf($needsAddress && ! $this->has('shipping_address')), 'nullable', 'string', 'max:1000'],
            'shipping_address' => [Rule::requiredIf($needsAddress && ! $this->has('delivery_address')), 'nullable', 'array'],
            'shipping_address.recipient_name' => [Rule::requiredIf($needsAddress && ! $this->has('delivery_address')), 'nullable', 'string', 'max:120'],
            'shipping_address.phone' => [Rule::requiredIf($needsAddress && ! $this->has('recipient_phone')), 'nullable', 'string', 'max:30'],
            'shipping_address.address' => [Rule::requiredIf($needsAddress && ! $this->has('delivery_address')), 'nullable', 'string', 'max:500'],
            'shipping_address.city' => [Rule::requiredIf($needsAddress && ! $this->has('delivery_address')), 'nullable', 'string', 'max:100'],
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $merge = [];

        if (! $this->has('fulfillment_method')) {
            $orderType = $this->input('order_type');
            if ($orderType === 'shipping' || $orderType === OrderType::Delivery->value) {
                $merge['fulfillment_method'] = OrderType::Delivery->value;
            } elseif ($orderType === 'store_pickup' || $orderType === OrderType::StorePickup->value) {
                $merge['fulfillment_method'] = OrderType::StorePickup->value;
            }
        }

        $fulfillmentMethod = $merge['fulfillment_method'] ?? $this->input('fulfillment_method');
        if ($fulfillmentMethod === OrderType::StorePickup->value) {
            $merge['delivery_address'] = null;
            $merge['shipping_address'] = null;
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'recipient_name' => 'nama penerima',
            'recipient_phone' => 'nomor telepon',
            'delivery_address' => 'alamat pengiriman',
            'shipping_address.recipient_name' => 'nama penerima',
            'shipping_address.phone' => 'nomor telepon',
            'shipping_address.address' => 'alamat lengkap',
            'shipping_address.city' => 'kota',
        ];
    }
}
