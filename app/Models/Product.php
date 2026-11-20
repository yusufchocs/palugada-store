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
use Illuminate\Database\Eloquent\Relations\HasMany;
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
 * @property string $imei
 * @property numeric-string $cost_price
 * @property numeric-string $selling_price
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
    'imei',
    'cost_price',
    'selling_price',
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
#[Hidden(['imei', 'cost_price'])]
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
    protected $appends = ['main_image_url', 'gallery_image_urls', 'image_urls', 'images', 'model_name', 'ram_storage', 'created_by', 'masked_imei', 'qc_checklist_labels'];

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
            'battery_health' => 'integer',
            'qc_passed' => 'boolean',
            'warranty_days' => 'integer',
            'cost_price' => 'decimal:2',
            'selling_price' => 'decimal:2',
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
     * The admin who entered this unit into the catalog.
     *
     * @return BelongsTo<Admin, $this>
     */
    public function createdByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by_admin');
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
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
     * Legacy alias for photos.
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
     * Legacy alias for created_by_admin column.
     *
     * @return Attribute<int|null, never>
     */
    protected function createdBy(): Attribute
    {
        return Attribute::get(fn (): ?int => $this->created_by_admin);
    }

    /**
     * Legacy alias for name.
     *
     * @return Attribute<string, string>
     */
    protected function modelName(): Attribute
    {
        return Attribute::make(
            get: fn (): string => $this->name ?? '',
            set: fn (string $value): array => ['name' => $value],
        );
    }

    /**
     * Legacy alias for variant.
     *
     * @return Attribute<string, string>
     */
    protected function ramStorage(): Attribute
    {
        return Attribute::make(
            get: fn (): string => $this->variant ?? '',
            set: fn (string $value): array => ['variant' => $value],
        );
    }

    /**
     * Mutator and accessor for status.
     *
     * @return Attribute<UnitStatus, mixed>
     */
    protected function status(): Attribute
    {
        return Attribute::make(
            get: fn ($value): UnitStatus => $value instanceof UnitStatus
                ? $value
                : (UnitStatus::tryFrom(strtoupper((string) $value)) ?? UnitStatus::Available),
            set: function ($value) {
                if ($value instanceof UnitStatus) {
                    return ['status' => $value->value];
                }
                $str = strtoupper((string) $value);
                if ($str === 'ARCHIVED') {
                    return ['status' => UnitStatus::Sold->value];
                }
                if ($str === 'PENDING_PAYMENT') {
                    return ['status' => UnitStatus::Booking->value];
                }

                return ['status' => (UnitStatus::tryFrom($str) ?? UnitStatus::Available)->value];
            },
        );
    }

    /**
     * Legacy alias for completeness.
     *
     * @return Attribute<string, string>
     */
    protected function accessories(): Attribute
    {
        return Attribute::make(
            get: fn (): string => $this->completeness ?? '',
            set: fn (string $value): array => ['completeness' => $value],
        );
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
    public static function slugFor(string $name, string $variant, string $imei): string
    {
        return Str::slug(implode(' ', [$name, $variant, Str::substr($imei, -4)]));
    }

    /**
     * Gross profit this unit yields at its display price.
     *
     * @return Attribute<numeric-string, never>
     */
    protected function grossProfit(): Attribute
    {
        return Attribute::get(fn (): string => bcsub($this->selling_price, $this->cost_price, 2));
    }

    /**
     * Resolve route bindings by slug, as used by /products/{slug}.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
