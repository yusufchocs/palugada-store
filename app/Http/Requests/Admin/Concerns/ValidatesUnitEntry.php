<?php

namespace App\Http\Requests\Admin\Concerns;

use App\Enums\ProductCategory;
use App\Enums\UnitStatus;
use App\Models\Brand;
use App\Models\Product;
use App\Support\AppleCatalog;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * ATURAN BERSAMA FORMULIR UNIT HP
 *
 * Formulir "Tambah Unit" (StoreProductRequest) dan "Ubah Unit"
 * (UpdateProductRequest) memeriksa isian yang hampir sama. Aturan yang sama
 * dikumpulkan di sini supaya cukup ditulis sekali.
 */
trait ValidatesUnitEntry
{
    /**
     * Aturan untuk semua isian data unit (tanpa foto).
     *
     * @param  Product|null  $product  Unit yang sedang diubah, atau null saat menambah unit baru.
     * @return array<string, mixed>
     */
    protected function unitRules(?Product $product = null): array
    {
        return [
            'brand_id' => ['required', 'integer', Rule::exists('brands', 'id')],
            'category' => ['required', Rule::enum(ProductCategory::class)],
            'name' => ['required', 'string', 'max:150'],
            // Contoh: "128 GB · Black". Katalog membaca ukuran penyimpanan
            // dan warna dari isian ini, jadi keduanya wajib ada.
            'variant' => ['required', 'string', 'max:100', 'regex:/^[^·]*[^·\s][^·]* · .*\S.*$/u'],
            // Rupiah bulat. Batas bawah dan atas menangkap salah ketik angka nol.
            'price' => ['required', 'integer', 'min:10000', 'max:1000000000'],
            // IMEI (atau nomor seri) tidak boleh dipakai dua unit. Saat mengubah,
            // unit itu sendiri dikecualikan.
            'imei' => ['required', 'string', $this->identifierFormat(), Rule::unique('products', 'imei')->ignore($product?->id)],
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
        ];
    }

    /**
     * Bentuk isian kolom IMEI menurut jenis perangkat.
     *  - HP: wajib IMEI, 14-16 angka.
     *  - Smartwatch dan tablet: banyak yang versi Wi-Fi tanpa IMEI, jadi boleh
     *    IMEI atau nomor seri, 8-20 huruf/angka tanpa spasi.
     * Kalau jenis perangkatnya tidak dikenal, dipakai aturan HP yang lebih ketat.
     */
    private function identifierFormat(): string
    {
        $category = ProductCategory::tryFrom((string) $this->input('category'));

        return $category?->requiresImei() === false
            ? 'regex:/^[A-Za-z0-9]{8,20}$/'
            : 'digits_between:14,16';
    }

    /**
     * Aturan untuk satu file foto: harus gambar JPG/PNG/WebP dan tidak melebihi
     * batas ukuran (5 MB, atau lebih kecil kalau batas upload PHP lebih rendah).
     *
     * @return array<int, mixed>
     */
    protected function photoRules(): array
    {
        return ['image', 'mimes:jpg,jpeg,png,webp', 'max:'.Product::maxPhotoKilobytes()];
    }

    /**
     * Batas jumlah foto per unit, dari config/palugada.php.
     */
    protected function maxImages(): int
    {
        return (int) config('palugada.products.max_images');
    }

    /**
     * Pengecekan tambahan untuk HP merek Apple: model harus iPhone yang benar-benar
     * ada, dan kombinasi penyimpanan + warnanya harus resmi (lihat AppleCatalog).
     * Merek lain, serta Apple Watch dan iPad, boleh diketik bebas.
     */
    protected function checkAppleCatalog(Validator $validator): void
    {
        if ($validator->errors()->hasAny(['brand_id', 'category', 'name', 'variant'])) {
            return;
        }

        if ($this->enum('category', ProductCategory::class) !== ProductCategory::Phone) {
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
     * Ubah isian formulir yang sudah lolos validasi menjadi kolom-kolom tabel
     * `products`. Isian opsional yang dikosongkan diisi nilai bawaan.
     *
     * @return array<string, mixed>
     */
    public function unitAttributes(): array
    {
        $data = $this->validated();

        $attributes = [
            'brand_id' => $data['brand_id'],
            'category' => $data['category'],
            'name' => $data['name'],
            'imei' => $data['imei'],
            'variant' => $data['variant'],
            'price' => $data['price'],
            'battery_health' => $data['battery_health'] ?? null,
            'icloud_status' => $data['icloud_status'] ?? 'Aman · sudah logout',
            'region' => $data['region'] ?? 'Indonesia (PA/A)',
            'true_tone' => $data['true_tone'] ?? 'Berfungsi',
            'face_id' => $data['face_id'] ?? 'Berfungsi',
            'physical_condition' => $data['physical_condition'] ?? 'Sangat baik, mulus',
            'completeness' => $data['completeness'] ?? 'Unit, kabel charger, box',
            'service_history' => $data['service_history'] ?? 'Belum pernah servis',
            'qc_passed' => $data['qc_passed'],
            'qc_checklist' => array_values($data['qc_checklist'] ?? []),
            'qc_notes' => $data['qc_notes'] ?? null,
            'warranty_days' => $data['warranty_days'],
            // Unit yang terjual tidak boleh jadi unggulan.
            'is_featured' => $data['status'] !== UnitStatus::Sold->value && $data['is_featured'],
            'status' => $data['status'],
        ];

        // Formulir tidak punya isian is_hidden. Kalau tidak dikirim, nilai
        // yang sudah tersimpan dibiarkan.
        if (array_key_exists('is_hidden', $data)) {
            $attributes['is_hidden'] = $data['is_hidden'] ?? false;
        }

        return $attributes;
    }

    /**
     * Di formulir ini "name" berarti model perangkat, bukan nama orang.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['name' => 'model', 'category' => 'jenis perangkat'];
    }

    /**
     * Pesan error berbahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        $limit = round(Product::maxPhotoKilobytes() / 1024, 1);
        $tooBig = "Foto terlalu besar. Ukuran maksimal {$limit} MB per foto.";
        $wrongType = 'File harus berupa foto JPG, PNG, atau WebP.';

        return [
            'images.*.uploaded' => $tooBig,
            'images.*.max' => $tooBig,
            'images.*.image' => $wrongType,
            'images.*.mimes' => $wrongType,
            'imei.regex' => 'Isi IMEI atau nomor seri: 8-20 huruf dan angka, tanpa spasi.',
            'variant.required' => 'Isi penyimpanan dan warna unit.',
            'variant.regex' => 'Isi penyimpanan dan warna unit.',
            'price.required' => 'Isi harga unit.',
            'price.integer' => 'Harga harus berupa angka bulat dalam rupiah.',
            'price.min' => 'Harga minimal Rp 10.000.',
            'price.max' => 'Harga maksimal Rp 1.000.000.000.',
        ];
    }
}
