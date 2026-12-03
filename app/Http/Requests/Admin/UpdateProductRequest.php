<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Admin\Concerns\ValidatesUnitEntry;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * VALIDASI FORMULIR "UBAH UNIT" (pemilik)
 *
 * Aturan isian data unit ada di trait ValidatesUnitEntry. Di sini aturan
 * khusus untuk mengubah:
 *  - foto lama yang dipertahankan (kept_images) + foto baru (images),
 *  - status unit tidak boleh diubah kalau unit sedang ada di pesanan.
 */
class UpdateProductRequest extends FormRequest
{
    use ValidatesUnitEntry;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $product = $this->product();

        return [
            ...$this->unitRules($product),
            'kept_images' => ['nullable', 'array', 'max:'.$this->maxImages()],
            // Hanya foto milik unit ini sendiri yang boleh dipertahankan.
            'kept_images.*' => ['string', 'distinct', Rule::in($product->images ?? [])],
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
            $this->checkOpenOrder($validator);
            $this->checkPhotoCount($validator);
        });
    }

    /**
     * Status unit tidak boleh diubah lewat formulir kalau unit sedang dipegang
     * pesanan. Perubahannya harus lewat pesanan itu di Meja Kasir.
     */
    private function checkOpenOrder(Validator $validator): void
    {
        $product = $this->product();

        if ($product === null || $this->input('status') === $product->status->value) {
            return;
        }

        if ($order = Order::holding($product)) {
            $validator->errors()->add('status', "Status tidak bisa diubah karena unit ada di pesanan {$order->code}.");
        }
    }

    /**
     * Jumlah foto lama yang dipertahankan + foto baru:
     *  - tidak boleh nol kalau unit sebelumnya punya foto,
     *  - tidak boleh melebihi batas maksimum.
     *
     * Unit lama yang dimasukkan sebelum foto diwajibkan boleh tetap tanpa foto.
     */
    private function checkPhotoCount(Validator $validator): void
    {
        $kept = count((array) $this->input('kept_images', []));
        $uploaded = count((array) $this->file('images', []));
        $hadPhotos = ($this->product()->images ?? []) !== [];

        if ($hadPhotos && $kept + $uploaded < 1) {
            $validator->errors()->add('images', 'Unit harus punya minimal satu foto. Sisakan atau unggah satu foto.');
        }

        if ($kept + $uploaded > $this->maxImages()) {
            $validator->errors()->add('images', 'Jumlah foto melebihi batas maksimum.');
        }
    }

    /**
     * Unit yang sedang diubah, diambil dari URL /admin/products/{product}.
     */
    private function product(): ?Product
    {
        $product = $this->route('product');

        return $product instanceof Product ? $product : null;
    }
}
