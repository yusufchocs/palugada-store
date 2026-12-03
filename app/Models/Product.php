<?php

namespace App\Models;

use App\Enums\ProductCategory;
use App\Enums\UnitStatus;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * MODEL PRODUCT: SATU UNIT PERANGKAT BEKAS (tabel `products`)
 *
 * Perangkatnya bisa HP, smartwatch, atau tablet/iPad (kolom category).
 * Satu baris = satu unit fisik, dikenali dari IMEI atau nomor serinya. Dua
 * unit dengan model yang sama tetap disimpan sebagai dua baris.
 *
 * Isi file ini, berurutan:
 *  1. Daftar kolom, nilai bawaan, dan konversi tipe (casts)
 *  2. Relasi ke tabel lain
 *  3. Aturan bisnis (isBuyable)
 *  4. Filter query (scope) untuk katalog
 *  5. Kolom hitungan (accessor): URL foto, IMEI disamarkan, label QC
 *  6. Fungsi bantu: slug, lokasi foto, batas ukuran foto
 *
 * @property int $id
 * @property int $brand_id
 * @property ProductCategory $category
 * @property string $name
 * @property string $slug
 * @property string $variant
 * @property int|null $price Harga jual dalam rupiah bulat.
 * @property string $imei IMEI, atau nomor seri untuk smartwatch/tablet tanpa IMEI.
 * @property int|null $battery_health
 * @property string $icloud_status
 * @property string $region
 * @property string $true_tone
 * @property string $face_id
 * @property string $physical_condition
 * @property string $completeness
 * @property string $service_history
 * @property int $warranty_days
 * @property UnitStatus $status
 * @property bool $is_featured
 * @property bool $is_hidden
 * @property bool $qc_passed
 * @property array<int, string>|null $qc_checklist
 * @property string|null $qc_notes
 * @property string|null $main_image
 * @property array<int, string>|null $gallery_images
 * @property int|null $created_by_admin
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'brand_id',
    'category',
    'name',
    'slug',
    'variant',
    'price',
    'imei',
    'battery_health',
    'icloud_status',
    'region',
    'true_tone',
    'face_id',
    'physical_condition',
    'completeness',
    'service_history',
    'warranty_days',
    'status',
    'is_featured',
    'is_hidden',
    'qc_passed',
    'qc_checklist',
    'qc_notes',
    'main_image',
    'gallery_images',
    'created_by_admin',
])]
// IMEI lengkap tidak pernah dikirim ke browser pembeli. Yang tampil hanya masked_imei.
#[Hidden(['imei'])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    // ---------------------------------------------------------------------
    // 1. KOLOM, NILAI BAWAAN, DAN CASTS
    // ---------------------------------------------------------------------

    /**
     * Komponen yang dicek toko pada setiap unit (checklist QC).
     * Kunci kiri disimpan di kolom qc_checklist, kanan adalah labelnya.
     * True Tone dan Face ID punya kolom sendiri karena bisa saja tidak ada di model tertentu.
     *
     * @var array<string, string>
     */
    public const QC_CHECKLIST = [
        'screen' => 'Layar & Touchscreen',
        'camera' => 'Kamera Depan & Belakang',
        'speaker' => 'Speaker & Mikrofon',
        'signal' => 'Sinyal, Wi-Fi & Bluetooth',
    ];

    /**
     * Pilihan hasil cek True Tone dan Face ID.
     *
     * @var list<string>
     */
    public const SENSOR_STATES = ['Berfungsi', 'Tidak Berfungsi', 'Tidak Ada'];

    /**
     * Kolom hitungan (bagian 5) yang ikut dikirim ke halaman React.
     *
     * @var list<string>
     */
    protected $appends = ['image_urls', 'images', 'masked_imei', 'qc_checklist_labels'];

    /**
     * Nilai bawaan unit baru, sama dengan nilai bawaan di database.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'category' => 'PHONE',
        'qc_passed' => true,
        'warranty_days' => 30,
        'is_featured' => false,
        'is_hidden' => false,
        'status' => 'AVAILABLE',
        'icloud_status' => 'Aman · sudah logout',
        'region' => 'Indonesia (PA/A)',
        'true_tone' => 'Berfungsi',
        'face_id' => 'Berfungsi',
        'physical_condition' => 'Sangat baik, mulus',
        'completeness' => 'Unit, kabel charger, box',
        'service_history' => 'Belum pernah servis',
    ];

    /**
     * Konversi otomatis isi kolom database ke tipe PHP.
     * Contoh: teks "AVAILABLE" → UnitStatus::Available, 0/1 → false/true,
     * teks JSON → array.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => ProductCategory::class,
            'status' => UnitStatus::class,
            'price' => 'integer',
            'battery_health' => 'integer',
            'qc_passed' => 'boolean',
            'warranty_days' => 'integer',
            'is_featured' => 'boolean',
            'is_hidden' => 'boolean',
            'gallery_images' => 'array',
            'qc_checklist' => 'array',
        ];
    }

    // ---------------------------------------------------------------------
    // 2. RELASI
    // ---------------------------------------------------------------------

    /**
     * Merek unit ini (products.brand_id → brands.id).
     *
     * @return BelongsTo<Brand, $this>
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * Akun yang memasukkan unit ini (products.created_by_admin → users.id).
     *
     * @return BelongsTo<User, $this>
     */
    public function createdByAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_admin');
    }

    // ---------------------------------------------------------------------
    // 3. ATURAN BISNIS
    // ---------------------------------------------------------------------

    /**
     * Apakah unit ini bisa dibeli sekarang?
     * Syarat: status Ready (AVAILABLE), tidak disembunyikan, dan sudah punya harga.
     */
    public function isBuyable(): bool
    {
        return $this->status === UnitStatus::Available && ! $this->is_hidden && $this->price !== null;
    }

    // ---------------------------------------------------------------------
    // 4. FILTER QUERY (SCOPE)
    // Dipanggil seperti method biasa: Product::query()->listed()->featured()->get()
    // ---------------------------------------------------------------------

    /**
     * Hanya unit berstatus Ready (AVAILABLE).
     *
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    #[Scope]
    protected function available(Builder $query): Builder
    {
        return $query->where('status', UnitStatus::Available);
    }

    /**
     * Hanya unit yang tampil di katalog: belum terjual dan tidak disembunyikan.
     * Unit Booking tetap tampil dengan label "Tidak Ready".
     *
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    #[Scope]
    protected function listed(Builder $query): Builder
    {
        return $query->where('status', '!=', UnitStatus::Sold)->where('is_hidden', false);
    }

    /**
     * Hanya unit unggulan untuk beranda.
     *
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    #[Scope]
    protected function featured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    /**
     * Filter jenis perangkat: HP, smartwatch, atau tablet.
     *
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    #[Scope]
    protected function ofCategory(Builder $query, ProductCategory $category): Builder
    {
        return $query->where('category', $category);
    }

    /**
     * Filter merek berdasarkan slug, misalnya "samsung".
     * "android" bukan merek: artinya semua merek selain Apple.
     *
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    #[Scope]
    protected function ofBrand(Builder $query, string $brandSlug): Builder
    {
        return $query->whereHas('brand', fn (Builder $brand) => $brandSlug === 'android'
            ? $brand->where('slug', '!=', 'apple')
            : $brand->where('slug', $brandSlug));
    }

    /**
     * Filter ukuran penyimpanan, misalnya "128 GB".
     * Dicocokkan utuh, supaya "8 GB" tidak ikut menemukan "128 GB".
     *
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    #[Scope]
    protected function withStorage(Builder $query, string $storage): Builder
    {
        return $query->where(fn (Builder $variant) => $variant
            ->where('variant', $storage)
            ->orWhere('variant', 'like', "{$storage} · %"));
    }

    /**
     * Cari berdasarkan nama model, tanpa membedakan huruf besar dan kecil.
     *
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    #[Scope]
    protected function nameContains(Builder $query, string $search): Builder
    {
        return $query->whereLike('name', "%{$search}%", caseSensitive: false);
    }

    // ---------------------------------------------------------------------
    // 5. KOLOM HITUNGAN (ACCESSOR)
    // Tidak disimpan di database, dihitung saat dibaca.
    // Nama method camelCase dibaca sebagai snake_case: maskedImei() → $product->masked_imei
    // ---------------------------------------------------------------------

    /**
     * URL foto utama, atau null kalau belum ada foto.
     *
     * @return Attribute<string|null, never>
     */
    protected function mainImageUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            if (blank($this->main_image)) {
                return null;
            }

            return Storage::disk(self::imagesDisk())->url($this->main_image);
        });
    }

    /**
     * Semua foto sebagai satu daftar. Foto pertama adalah foto utama.
     *
     * Bisa dibaca DAN diisi. Saat diisi ($product->images = [...]), elemen
     * pertama disimpan ke kolom main_image dan sisanya ke gallery_images.
     *
     * @return Attribute<array<int, string>, array<int, string>>
     */
    protected function images(): Attribute
    {
        return Attribute::make(
            get: function (): array {
                $images = [];

                if ($this->main_image) {
                    $images[] = $this->main_image;
                }

                return array_merge($images, $this->gallery_images ?? []);
            },
            set: function (?array $value): array {
                $value = $value ?? [];

                return [
                    'main_image' => $value[0] ?? null,
                    'gallery_images' => json_encode(array_values(array_slice($value, 1))),
                ];
            },
        );
    }

    /**
     * URL semua foto (utama + galeri), untuk ditampilkan di browser.
     *
     * @return Attribute<list<string>, never>
     */
    protected function imageUrls(): Attribute
    {
        return Attribute::get(function (): array {
            $urls = [];

            if ($this->main_image_url) {
                $urls[] = $this->main_image_url;
            }

            return array_merge($urls, $this->gallery_image_urls ?? []);
        });
    }

    /**
     * URL setiap foto galeri.
     *
     * @return Attribute<array<int, string>, never>
     */
    protected function galleryImageUrls(): Attribute
    {
        return Attribute::get(fn (): array => array_map(
            fn (string $path): string => Storage::disk(self::imagesDisk())->url($path),
            $this->gallery_images ?? [],
        ));
    }

    /**
     * IMEI yang disamarkan kecuali 4 angka terakhir, misalnya "***********1234".
     *
     * @return Attribute<string, never>
     */
    protected function maskedImei(): Attribute
    {
        return Attribute::get(function (): string {
            $imei = $this->imei ?? '';

            return Str::mask($imei, '*', 0, max(0, Str::length($imei) - 4));
        });
    }

    /**
     * Label komponen QC yang lolos, misalnya ["Layar & Touchscreen", ...].
     *
     * @return Attribute<list<string>, never>
     */
    protected function qcChecklistLabels(): Attribute
    {
        return Attribute::get(fn (): array => $this->passedChecklistLabels());
    }

    /**
     * Ambil label dari QC_CHECKLIST untuk setiap kode yang tersimpan di qc_checklist,
     * sesuai urutan checklist.
     *
     * @return list<string>
     */
    private function passedChecklistLabels(): array
    {
        return array_values(array_intersect_key(
            self::QC_CHECKLIST,
            array_flip($this->qc_checklist ?? []),
        ));
    }

    // ---------------------------------------------------------------------
    // 6. FUNGSI BANTU
    // ---------------------------------------------------------------------

    /**
     * Folder foto milik unit ini, misalnya "products/12".
     */
    public function imagesDirectory(): string
    {
        $basePath = (string) config('palugada.products.images_base_path');

        return trim($basePath, '/').'/'.$this->id;
    }

    /**
     * Ukuran foto terbesar yang diterima, dalam kilobyte: 5 MB, atau lebih
     * kecil kalau batas upload PHP di server lebih rendah.
     */
    public static function maxPhotoKilobytes(): int
    {
        return (int) min(5 * 1024, floor(UploadedFile::getMaxFilesize() / 1024));
    }

    /**
     * Nama "disk" penyimpanan foto unit (lihat config/filesystems.php).
     */
    public static function imagesDisk(): string
    {
        return (string) config('palugada.products.images_disk');
    }

    /**
     * Buat slug URL unit dari nama, varian, dan 4 angka terakhir IMEI.
     * Contoh: "iphone-13-128-gb-black-1234".
     *
     * Kalau slug itu sudah dipakai unit lain, ditambah angka: "-2", "-3", dan seterusnya.
     *
     * @param  int|null  $ignoreId  Id unit yang sedang diubah, supaya slug-nya sendiri tidak dianggap bentrok.
     */
    public static function slugFor(string $name, string $variant, string $imei, ?int $ignoreId = null): string
    {
        $base = Str::slug(implode(' ', [$name, $variant, Str::substr($imei, -4)]));
        $slug = $base;

        for ($copy = 2; self::query()->where('slug', $slug)->whereKeyNot($ignoreId ?? 0)->exists(); $copy++) {
            $slug = "{$base}-{$copy}";
        }

        return $slug;
    }

    /**
     * URL detail produk memakai slug, bukan id: /products/{slug}
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
