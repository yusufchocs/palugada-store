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

        $messages = [];

        foreach (['images.*', 'gallery_files.*', 'main_image_file'] as $field) {
            $messages["{$field}.uploaded"] = $tooBig;
            $messages["{$field}.max"] = $tooBig;
            $messages["{$field}.image"] = $wrongType;
            $messages["{$field}.mimes"] = $wrongType;
        }

        return $messages;
    }
}
