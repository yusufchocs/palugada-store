<?php

namespace App\Http\Requests\Admin\Concerns;

use App\Models\Brand;
use App\Models\Product;
use App\Support\AppleCatalog;
use Illuminate\Validation\Validator;

/**
 * Checks shared by the create and edit unit forms.
 */
trait ValidatesUnitEntry
{
    /**
     * An Apple unit must name a real iPhone in a storage size and color it
     * was actually sold in. Other brands are entered freely.
     */
    protected function checkAppleCatalog(Validator $validator): void
    {
        if ($validator->errors()->hasAny(['brand_id', 'name', 'variant'])) {
            return;
        }

        $brand = Brand::query()->find($this->integer('brand_id'));

        if (! $brand?->isApple()) {
            return;
        }

        $name = (string) $this->string('name');

        if (AppleCatalog::model($name) === null) {
            $validator->errors()->add('name', 'Pilih model iPhone dari daftar.');

            return;
        }

        if (! AppleCatalog::hasVariant($name, (string) $this->string('variant'))) {
            $validator->errors()->add('variant', "Pilih storage dan warna resmi yang tersedia untuk {$name}.");
        }
    }

    /**
     * The storefront reads the storage size and the color from this one value,
     * so both must be filled in: "128 GB · Black".
     *
     * @return array<int, string>
     */
    protected function variantRules(): array
    {
        return ['required', 'string', 'max:100', 'regex:/^[^·]*[^·\s][^·]* · .*\S.*$/u'];
    }

    /**
     * @return array<string, string>
     */
    protected function variantMessages(): array
    {
        return [
            'variant.required' => 'Isi penyimpanan dan warna unit.',
            'variant.regex' => 'Isi penyimpanan dan warna unit.',
        ];
    }

    /**
     * Whole rupiah. The limits catch a price typed with digits missing or
     * doubled.
     *
     * @return array<int, string>
     */
    protected function priceRules(): array
    {
        return ['required', 'integer', 'min:10000', 'max:1000000000'];
    }

    /**
     * @return array<string, string>
     */
    protected function priceMessages(): array
    {
        return [
            'price.required' => 'Isi harga unit.',
            'price.integer' => 'Harga harus berupa angka bulat dalam rupiah.',
            'price.min' => 'Harga minimal Rp 10.000.',
            'price.max' => 'Harga maksimal Rp 1.000.000.000.',
        ];
    }

    /**
     * Rules for one uploaded photo, capped at what PHP will accept.
     *
     * @return array<int, mixed>
     */
    protected function photoRules(): array
    {
        return ['image', 'mimes:jpg,jpeg,png,webp', 'max:'.Product::maxPhotoKilobytes()];
    }

    /**
     * @return array<string, string>
     */
    protected function photoMessages(): array
    {
        $limit = round(Product::maxPhotoKilobytes() / 1024, 1);
        $tooBig = "Foto terlalu besar. Ukuran maksimal {$limit} MB per foto.";
        $wrongType = 'File harus berupa foto JPG, PNG, atau WebP.';

        return [
            'images.*.uploaded' => $tooBig,
            'images.*.max' => $tooBig,
            'images.*.image' => $wrongType,
            'images.*.mimes' => $wrongType,
        ];
    }
}
