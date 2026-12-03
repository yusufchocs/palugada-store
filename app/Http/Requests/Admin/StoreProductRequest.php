<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Admin\Concerns\ValidatesUnitEntry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * VALIDASI FORMULIR "TAMBAH UNIT" (pemilik)
 *
 * Aturan isian data unit ada di trait ValidatesUnitEntry. Di sini hanya
 * aturan foto: unit baru wajib punya minimal satu foto.
 */
class StoreProductRequest extends FormRequest
{
    use ValidatesUnitEntry;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...$this->unitRules(),
            'images' => ['nullable', 'array', 'max:'.$this->maxImages()],
            'images.*' => $this->photoRules(),
        ];
    }

    /**
     * Pengecekan tambahan setelah aturan dasar dijalankan.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $this->checkAppleCatalog($validator);

            if (! $this->hasFile('images') && ! $validator->errors()->has('images.*')) {
                $validator->errors()->add('images', 'Unggah minimal satu foto kondisi asli unit.');
            }
        });
    }
}
