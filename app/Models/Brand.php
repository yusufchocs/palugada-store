<?php

namespace App\Models;

use Database\Factories\BrandFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * MODEL BRAND: MEREK HP (tabel `brands`)
 *
 * Contoh: Apple, Samsung, Xiaomi. Daftar awalnya diisi oleh BrandSeeder.
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'slug'])]
class Brand extends Model
{
    /** @use HasFactory<BrandFactory> */
    use HasFactory;

    /**
     * Semua unit dengan merek ini.
     *
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * Apakah merek ini Apple?
     * Unit Apple harus dipilih dari daftar iPhone resmi (AppleCatalog),
     * sedangkan merek lain boleh diketik bebas.
     */
    public function isApple(): bool
    {
        return Str::lower(trim($this->name)) === 'apple';
    }

    /**
     * Filter katalog memakai slug merek, bukan id: ?brand=samsung
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
