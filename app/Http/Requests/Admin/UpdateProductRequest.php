<?php

namespace App\Http\Requests\Admin;

use App\Enums\UnitStatus;
use App\Http\Requests\Admin\Concerns\ValidatesUnitEntry;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateProductRequest extends FormRequest
{
    use ValidatesUnitEntry;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $product = $this->route('product');
        $productId = $product instanceof Product ? $product->id : null;

        return [
            'brand_id' => ['required', 'integer', Rule::exists('brands', 'id')],
            'name' => ['required', 'string', 'max:150'],
            'variant' => $this->variantRules(),
            'price' => $this->priceRules(),
            'imei' => [
                'required',
                'string',
                'digits_between:14,16',
                Rule::unique('products', 'imei')->ignore($productId),
            ],
            'battery_health' => ['nullable', 'integer', 'between:0,100'],
            'icloud_status' => ['nullable', 'string', 'max:100'],
            'region' => ['nullable', 'string', 'max:100'],
            'true_tone' => ['nullable', Rule::in(Product::SENSOR_STATES)],
            'face_id' => ['nullable', Rule::in(Product::SENSOR_STATES)],
            'physical_condition' => ['nullable', 'string', 'max:255'],
            'completeness' => ['nullable', 'string', 'max:255'],
            'service_history' => ['nullable', 'string', 'max:255'],
            'qc_passed' => ['required', 'boolean'],
            'qc_checklist' => ['nullable', 'array'],
            'qc_checklist.*' => ['string', 'distinct', Rule::in(array_keys(Product::QC_CHECKLIST))],
            'qc_notes' => ['nullable', 'string', 'max:2000'],
            'warranty_days' => ['required', 'integer', 'between:0,365'],
            'is_featured' => ['required', 'boolean'],
            'is_hidden' => ['nullable', 'boolean'],
            'status' => ['required', Rule::enum(UnitStatus::class)],
            'kept_images' => ['nullable', 'array', 'max:'.config('palugada.products.max_images')],
            // Only this unit's own photos can be kept.
            'kept_images.*' => ['string', 'distinct', Rule::in($product instanceof Product ? $product->images : [])],
            'images' => ['nullable', 'array', 'max:'.config('palugada.products.max_images')],
            'images.*' => $this->photoRules(),
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $this->checkAppleCatalog($validator);
            $this->checkOpenOrder($validator);

            $kept = count((array) $this->input('kept_images', []));
            $uploaded = count((array) $this->file('images', []));

            // A unit entered before photos were required may be edited without
            // one, but a unit that has photos cannot lose the last of them.
            $product = $this->route('product');
            $hadPhotos = $product instanceof Product && $product->images !== [];

            if ($hadPhotos && $kept + $uploaded < 1) {
                $validator->errors()->add('images', 'Unit harus punya minimal satu foto. Sisakan atau unggah satu foto.');
            }

            if ($kept + $uploaded > (int) config('palugada.products.max_images')) {
                $validator->errors()->add('images', 'Jumlah foto melebihi batas maksimum.');
            }
        });
    }

    /**
     * Editing may not change the stock state of a unit an order holds.
     */
    private function checkOpenOrder(Validator $validator): void
    {
        $product = $this->route('product');

        if (! $product instanceof Product || $this->input('status') === $product->status->value) {
            return;
        }

        if ($order = Order::holding($product)) {
            $validator->errors()->add('status', "Status tidak bisa diubah karena unit ada di pesanan {$order->code}.");
        }
    }

    /**
     * On this form "name" is the phone model, not a person's name.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['name' => 'model'];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...$this->photoMessages(),
            ...$this->variantMessages(),
            ...$this->priceMessages(),
        ];
    }
}
