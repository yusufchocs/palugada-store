<?php

namespace App\Models;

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
 * A single physical second-hand unit. One row is always exactly one unit of
 * stock, identified by its IMEI.
 *
 * @property int $id
 * @property int $brand_id
 * @property string $name
 * @property string $slug
 * @property string $variant
 * @property int|null $price Selling price in whole rupiah.
 * @property string $imei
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
#[Hidden(['imei'])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /**
     * Components the store checks on every unit, keyed by the value stored in
     * qc_checklist. True Tone and Face ID have columns of their own because
     * they can also be absent from a model altogether.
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
     * States a True Tone or Face ID check can end in.
     *
     * @var list<string>
     */
    public const SENSOR_STATES = ['Berfungsi', 'Tidak Berfungsi', 'Tidak Ada'];

    /**
     * Accessors appended to the model's array and JSON form.
     *
     * @var list<string>
     */
    protected $appends = ['image_urls', 'images', 'masked_imei', 'qc_checklist_labels'];

    /**
     * Default attribute values mirroring the database defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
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
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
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

    /**
     * @return BelongsTo<Brand, $this>
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * The account that entered this unit into the catalog.
     *
     * @return BelongsTo<User, $this>
     */
    public function createdByAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_admin');
    }

    /**
     * Whether a buyer can order this unit now.
     */
    public function isBuyable(): bool
    {
        return $this->status === UnitStatus::Available && ! $this->is_hidden && $this->price !== null;
    }

    /**
     * Units that may still be bought.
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
     * Units shown on the storefront. A booked unit stays visible as "not
     * ready"; a sold or hidden one disappears.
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
     * Units flagged by an admin for the home page featured section.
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
     * The directory path for this product's images.
     * Each device gets its own folder: products/{id}/
     */
    public function imagesDirectory(): string
    {
        $basePath = (string) config('palugada.products.images_base_path');

        return trim($basePath, '/').'/'.$this->id;
    }

    /**
     * Public URL for the main image.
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
     * Every photo as one ordered list; the first one is the main photo.
     *
     * @return Attribute<array<int, string>, array<int, string>>
     */
    protected function images(): Attribute
    {
        return Attribute::make(
            get: function (): array {
                $imgs = [];
                if ($this->main_image) {
                    $imgs[] = $this->main_image;
                }

                return array_merge($imgs, $this->gallery_images ?? []);
            },
            set: function (?array $value): array {
                $value = $value ?? [];
                $main = $value[0] ?? null;
                $gallery = array_values(array_slice($value, 1));

                return [
                    'main_image' => $main,
                    'gallery_images' => json_encode($gallery),
                ];
            },
        );
    }

    /**
     * Combined public URLs for all photos (main image + gallery).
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
     * Public URLs for each gallery photo.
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
     * IMEI with everything but the last four digits masked.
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
     * Labels of the checklist components this unit passed, in checklist order.
     *
     * @return Attribute<list<string>, never>
     */
    protected function qcChecklistLabels(): Attribute
    {
        return Attribute::get(fn (): array => $this->passedChecklistLabels());
    }

    /**
     * @return list<string>
     */
    private function passedChecklistLabels(): array
    {
        return array_values(array_intersect_key(
            self::QC_CHECKLIST,
            array_flip($this->qc_checklist ?? []),
        ));
    }

    /**
     * Largest photo the store accepts, in kilobytes: 5 MB, or less when the
     * server's PHP upload limit is lower.
     */
    public static function maxPhotoKilobytes(): int
    {
        return (int) min(5 * 1024, floor(UploadedFile::getMaxFilesize() / 1024));
    }

    /**
     * The filesystem disk holding unit photos.
     */
    public static function imagesDisk(): string
    {
        return (string) config('palugada.products.images_disk');
    }

    /**
     * Build the catalog slug for a unit.
     */
    public static function slugFor(string $name, string $variant, string $imei, ?int $ignoreId = null): string
    {
        $base = Str::slug(implode(' ', [$name, $variant, Str::substr($imei, -4)]));
        $slug = $base;

        // Two alike units can share the last four IMEI digits.
        for ($copy = 2; self::query()->where('slug', $slug)->whereKeyNot($ignoreId ?? 0)->exists(); $copy++) {
            $slug = "{$base}-{$copy}";
        }

        return $slug;
    }

    /**
     * Resolve route bindings by slug, as used by /products/{slug}.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
