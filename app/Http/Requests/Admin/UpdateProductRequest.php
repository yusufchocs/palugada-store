<?php

namespace App\Http\Requests\Admin;

use App\Enums\UnitStatus;
use App\Http\Requests\Admin\Concerns\ValidatesUnitEntry;
use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateProductRequest extends FormRequest
{
    use ValidatesUnitEntry;

    protected function prepareForValidation(): void
    {
        $merge = [];
        if (! $this->has('name') && $this->has('model_name')) {
            $merge['name'] = $this->input('model_name');
        }
        if (! $this->has('variant')) {
            $ram = $this->input('ram_storage');
            $color = $this->input('color');
            if ($ram || $color) {
                $merge['variant'] = trim(($ram ?? '').' · '.($color ?? ''), ' ·');
            }
        }
        if (! $this->has('completeness') && $this->has('accessories')) {
            $merge['completeness'] = $this->input('accessories');
        }
        if (! $this->has('kept_gallery_images') && $this->has('kept_images')) {
            $merge['kept_gallery_images'] = $this->input('kept_images');
        }
        if ($merge !== []) {
            $this->merge($merge);
        }
    }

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
            'variant' => ['required', 'string', 'max:100'],
            'imei' => [
                'required',
                'string',
                'digits_between:14,16',
                Rule::unique('products', 'imei')->ignore($productId),
            ],
            'cost_price' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'price_min' => ['required', 'numeric', 'min:0', 'max:9999999999', 'gte:cost_price'],
            'price_max' => ['required', 'numeric', 'min:0', 'max:9999999999', 'gte:price_min'],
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
            'main_image_file' => ['nullable', ...$this->photoRules()],
            'kept_gallery_images' => ['nullable', 'array', 'max:'.config('palugada.products.max_images')],
            'kept_gallery_images.*' => ['string'],
            'kept_images' => ['nullable', 'array', 'max:'.config('palugada.products.max_images')],
            'kept_images.*' => ['string', Rule::in($product instanceof Product ? ($product->images ?? []) : [])],
            'gallery_files' => ['nullable', 'array', 'max:'.config('palugada.products.max_images')],
            'gallery_files.*' => $this->photoRules(),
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

            $kept = count((array) ($this->input('kept_gallery_images') ?? $this->input('kept_images') ?? []));
            $uploaded = count((array) ($this->file('gallery_files') ?? $this->file('images') ?? []));
            if ($this->hasFile('main_image_file')) {
                $uploaded++;
            }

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
            'price_min.gte' => 'Harga terendah tidak boleh di bawah harga modal.',
            'price_max.gte' => 'Harga tertinggi tidak boleh di bawah harga terendah.',
            ...$this->photoMessages(),
        ];
    }
}
