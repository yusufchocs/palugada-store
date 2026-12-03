<?php

namespace App\Http\Controllers;

use App\Enums\ProductCategory;
use App\Enums\UnitStatus;
use App\Models\Brand;
use App\Models\Product;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * KATALOG (terbuka untuk semua pengunjung, tanpa login)
 *
 * URL:
 *  GET /products         → index : daftar unit, bisa difilter
 *  GET /products/{slug}  → show  : detail satu unit
 *
 * Filter yang bisa dipakai di URL:
 *  ?category=watch  jenis perangkat: phone (HP), watch (smartwatch), tablet
 *  ?brand=samsung   merek (atau "android" untuk semua selain Apple)
 *  ?storage=128 GB  ukuran penyimpanan
 *  ?search=iphone   cari nama model
 *  ?ready=1         hanya unit yang Ready
 */
class CatalogController extends Controller
{
    /**
     * Daftar unit di katalog, 12 per halaman, terbaru di atas.
     */
    public function index(Request $request): Response
    {
        $category = ProductCategory::fromSlug((string) $request->string('category'));
        $brandSlug = trim((string) $request->string('brand'));
        $storage = trim((string) $request->string('storage'));
        $search = trim((string) $request->string('search'));
        $readyOnly = $request->boolean('ready');

        // Setiap baris "when" hanya dijalankan kalau filternya diisi.
        $products = Product::query()
            ->listed()
            ->with('brand:id,name,slug')
            ->when($category !== null, fn (Builder $query) => $query->ofCategory($category))
            ->when($brandSlug !== '', fn (Builder $query) => $query->ofBrand($brandSlug))
            ->when($storage !== '', fn (Builder $query) => $query->withStorage($storage))
            ->when($search !== '', fn (Builder $query) => $query->nameContains($search))
            ->when($readyOnly, fn (Builder $query) => $query->where('status', UnitStatus::Available))
            ->latest('created_at')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('products/index', [
            'products' => $products,
            'categories' => array_map(
                fn (ProductCategory $option): array => ['value' => $option->slug(), 'label' => $option->label()],
                ProductCategory::cases(),
            ),
            // Hanya merek yang punya unit di katalog (dan di jenis perangkat
            // yang dipilih) yang ditampilkan sebagai pilihan.
            'brands' => Brand::query()
                ->whereHas('products', fn (Builder $query) => $query
                    ->listed()
                    ->when($category !== null, fn (Builder $query) => $query->ofCategory($category)))
                ->orderBy('name')
                ->get(['id', 'name', 'slug']),
            'storageOptions' => $this->storageOptions($category),
            'filters' => [
                'category' => $category?->slug(),
                'brand' => $brandSlug !== '' ? $brandSlug : null,
                'storage' => $storage !== '' ? $storage : null,
                'search' => $search !== '' ? $search : null,
                'ready' => $readyOnly,
            ],
        ]);
    }

    /**
     * Detail satu unit: galeri foto, hasil QC, garansi, dan 4 unit lain dari
     * merek dan jenis perangkat yang sama.
     * Unit yang sudah terjual atau disembunyikan menjawab 404 (tidak ditemukan).
     */
    public function show(Request $request, Product $product): Response
    {
        if (! $product->status->isListed() || $product->is_hidden) {
            throw new NotFoundHttpException;
        }

        return Inertia::render('products/show', [
            'product' => $product->load('brand:id,name,slug'),
            'inCart' => (bool) $request->user()?->cart()->whereKey($product->id)->exists(),
            'relatedProducts' => Product::query()
                ->listed()
                ->whereBelongsTo($product->brand)
                ->ofCategory($product->category)
                ->whereKeyNot($product->id)
                ->with('brand:id,name')
                ->take(4)
                ->get(),
        ]);
    }

    /**
     * Ukuran penyimpanan yang ada di katalog (di jenis perangkat yang dipilih),
     * dari yang terkecil. Varian "128 GB · Black" diambil bagian sebelum " · ",
     * yaitu "128 GB". Ukuran yang bukan GB/TB, seperti "44 mm" pada smartwatch,
     * tidak ikut karena bukan ukuran penyimpanan.
     *
     * @return list<string>
     */
    private function storageOptions(?ProductCategory $category): array
    {
        return array_values(
            Product::query()
                ->listed()
                ->when($category !== null, fn (Builder $query) => $query->ofCategory($category))
                ->pluck('variant')
                ->map(fn (string $variant): string => Str::before($variant, ' · '))
                ->filter(fn (string $size): bool => $this->gigabytes($size) > 0)
                ->unique()
                ->sortBy(fn (string $size): int => $this->gigabytes($size))
                ->all(),
        );
    }

    /**
     * Ubah label ukuran menjadi angka GB untuk pengurutan.
     * Yang dipakai adalah ukuran terakhir, jadi "8 GB / 256 GB" diurutkan sebagai 256.
     * "1 TB" dihitung 1024 GB.
     */
    private function gigabytes(string $size): int
    {
        preg_match_all('/(\d+)\s*(TB|GB)/i', $size, $matches, PREG_SET_ORDER);
        $last = end($matches);

        if ($last === false) {
            return 0;
        }

        return (int) $last[1] * (strtoupper($last[2]) === 'TB' ? 1024 : 1);
    }
}
