<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProductCategory;
use App\Enums\UnitStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DestroyProductRequest;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Http\Requests\Admin\UpdateProductStatusRequest;
use App\Models\Brand;
use App\Models\Order;
use App\Models\Product;
use App\Support\AppleCatalog;
use App\Support\ProductPhotos;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * KELOLA UNIT HP (khusus pemilik)
 *
 * URL (semua diawali /admin/products):
 *  GET    /                → index          : daftar unit, bisa dicari dan difilter
 *  GET    /create          → create         : formulir tambah unit
 *  POST   /                → store          : simpan unit baru
 *  GET    /{id}/edit       → edit           : formulir ubah unit
 *  POST   /{id}            → update         : simpan perubahan unit
 *  PATCH  /{id}/featured   → toggleFeatured : jadikan / lepas unggulan
 *  PATCH  /{id}/status     → updateStatus   : Ready / Booking / Terjual
 *  PATCH  /{id}/archive    → archive        : arsipkan (tandai terjual)
 *  DELETE /{id}            → destroy        : hapus permanen
 *
 * Aturan penting: unit yang sedang ada di pesanan web tidak boleh diubah
 * statusnya, diarsipkan, atau dihapus di sini. Pesanannya harus diselesaikan
 * atau dibatalkan dulu di Meja Kasir.
 */
class ProductController extends Controller
{
    /**
     * Daftar semua unit, 15 per halaman, terbaru di atas.
     * Bisa dicari berdasarkan nama atau IMEI, dan difilter berdasarkan status.
     */
    public function index(Request $request): Response|RedirectResponse
    {
        $search = trim((string) $request->string('search'));
        $status = UnitStatus::tryFrom(strtoupper(trim((string) $request->string('status'))));

        $products = Product::query()
            ->with('brand:id,name')
            ->when($search !== '', fn (Builder $query) => $query->where(
                fn (Builder $query) => $query
                    ->whereLike('name', "%{$search}%", caseSensitive: false)
                    ->orWhereLike('imei', "%{$search}%", caseSensitive: false)
            ))
            ->when($status !== null, fn (Builder $query) => $query->where('status', $status))
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString()
            // Pemilik boleh melihat IMEI lengkap (pembeli hanya melihat yang disamarkan).
            ->through(fn (Product $product): Product => $product->makeVisible('imei'));

        // Kalau unit terakhir di halaman terakhir diarsipkan atau dihapus,
        // halaman itu menjadi kosong. Pindahkan ke halaman terakhir yang masih ada isinya.
        if ($products->isEmpty() && $products->currentPage() > 1) {
            return redirect()->to($products->url($products->lastPage()));
        }

        return Inertia::render('admin/products/index', [
            'products' => $products,
            'filters' => [
                'search' => $search,
                'status' => $status?->value,
            ],
            'statuses' => $this->statusOptions(),
        ]);
    }

    /**
     * Tampilkan formulir tambah unit.
     */
    public function create(): Response
    {
        return Inertia::render('admin/products/form', [
            'product' => null,
            ...$this->formOptions(),
        ]);
    }

    /**
     * Simpan unit baru.
     *
     * Alur:
     *  1. Isian sudah diperiksa oleh StoreProductRequest.
     *  2. Simpan data unit dulu, supaya unit mendapat id.
     *  3. Simpan foto ke folder products/{id}/, lalu catat lokasinya.
     */
    public function store(StoreProductRequest $request): RedirectResponse
    {
        $product = new Product($request->unitAttributes());
        $product->slug = Product::slugFor($product->name, $product->variant, $product->imei);
        $product->created_by_admin = (int) Auth::id();
        $product->save();

        $product->images = ProductPhotos::store($this->uploadedPhotos($request), $product);
        $product->save();

        return redirect()
            ->route('admin.products.index')
            ->with('status', "Unit {$product->name} berhasil ditambahkan.");
    }

    /**
     * Tampilkan formulir ubah unit.
     */
    public function edit(Product $product): Response
    {
        return Inertia::render('admin/products/form', [
            'product' => $product->load('brand:id,name')->makeVisible('imei'),
            ...$this->formOptions(),
        ]);
    }

    /**
     * Simpan perubahan unit.
     *
     * Alur:
     *  1. Isian sudah diperiksa oleh UpdateProductRequest.
     *  2. Foto = foto lama yang dipertahankan + foto baru. Foto pertama menjadi
     *     foto utama di katalog.
     *  3. Simpan perubahan.
     *  4. Baru setelah berhasil disimpan, hapus file foto yang dibuang, supaya
     *     tidak ada foto yang hilang kalau penyimpanan gagal.
     */
    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        /** @var list<string> $keptPhotos */
        $keptPhotos = array_values($request->validated('kept_images') ?? []);
        $removedPhotos = array_values(array_diff($product->images, $keptPhotos));

        $product->fill($request->unitAttributes());
        $product->slug = Product::slugFor($product->name, $product->variant, $product->imei, $product->id);
        $product->images = [...$keptPhotos, ...ProductPhotos::store($this->uploadedPhotos($request), $product)];
        $product->save();

        ProductPhotos::delete($removedPhotos);

        return redirect()
            ->route('admin.products.index')
            ->with('status', "Unit {$product->name} berhasil diperbarui.");
    }

    /**
     * Jadikan unit sebagai unggulan di beranda, atau lepaskan.
     * Unit yang sudah terjual tidak bisa dijadikan unggulan.
     */
    public function toggleFeatured(Product $product): RedirectResponse
    {
        if ($product->status === UnitStatus::Sold && ! $product->is_featured) {
            return back()->with('status', "Unit {$product->name} sudah terjual, jadi tidak bisa dijadikan unggulan.");
        }

        $product->update(['is_featured' => ! $product->is_featured]);

        return back()->with('status', $product->is_featured
            ? "Unit {$product->name} ditandai sebagai unggulan."
            : "Unit {$product->name} dikeluarkan dari unggulan.");
    }

    /**
     * Ubah status unit secara manual: Ready, Booking (Tidak Ready), atau Terjual.
     * Dipakai untuk penjualan di luar web, misalnya pembeli datang langsung ke toko.
     */
    public function updateStatus(UpdateProductStatusRequest $request, Product $product): RedirectResponse
    {
        $status = UnitStatus::from((string) $request->validated('status'));

        if ($status !== $product->status && $refusal = $this->refusalIfInOrder($product)) {
            return back()->with('status', $refusal);
        }

        $product->update([
            'status' => $status,
            // Unit terjual sudah keluar dari toko, jadi tidak lagi unggulan.
            ...($status === UnitStatus::Sold ? ['is_featured' => false] : []),
        ]);

        return back()->with('status', match ($status) {
            UnitStatus::Booking => "Unit {$product->name} dibooking. Di katalog tertulis Tidak Ready.",
            UnitStatus::Sold => "Unit {$product->name} ditandai terjual.",
            UnitStatus::Available => "Unit {$product->name} tersedia lagi di katalog.",
        });
    }

    /**
     * Arsipkan unit: ditandai terjual dan hilang dari katalog, tetapi data dan
     * fotonya tetap disimpan.
     */
    public function archive(Product $product): RedirectResponse
    {
        if ($refusal = $this->refusalIfInOrder($product)) {
            return back()->with('status', $refusal);
        }

        $product->update([
            'status' => UnitStatus::Sold,
            'is_featured' => false,
        ]);

        return back(fallback: route('admin.products.index'))
            ->with('status', "Unit {$product->name} diarsipkan.");
    }

    /**
     * Hapus unit beserta fotonya secara permanen.
     * DestroyProductRequest mewajibkan pemilik mengetik "hapus" sebagai konfirmasi.
     *
     * Data dihapus lebih dulu. Kalau penghapusan data gagal, foto tetap aman.
     */
    public function destroy(DestroyProductRequest $request, Product $product): RedirectResponse
    {
        if ($refusal = $this->refusalIfInOrder($product)) {
            return back()->with('status', $refusal);
        }

        $photos = $product->images;

        $product->delete();

        ProductPhotos::delete($photos);
        ProductPhotos::deleteFolder($product);

        return back(fallback: route('admin.products.index'))
            ->with('status', "Unit {$product->name} dihapus permanen.");
    }

    /**
     * Pesan penolakan kalau unit sedang dipegang pesanan web, atau null kalau tidak.
     */
    private function refusalIfInOrder(Product $product): ?string
    {
        $order = Order::holding($product);

        return $order
            ? "Unit {$product->name} ada di pesanan {$order->code}. Batalkan pesanan itu dulu di Meja Kasir."
            : null;
    }

    /**
     * File foto baru yang diunggah di formulir.
     *
     * @return array<int, UploadedFile>
     */
    private function uploadedPhotos(Request $request): array
    {
        /** @var array<int, UploadedFile> $uploads */
        $uploads = $request->file('images', []);

        return $uploads;
    }

    /**
     * Pilihan-pilihan yang dibutuhkan formulir tambah dan ubah unit
     * (daftar merek, jenis perangkat, status, checklist QC, daftar iPhone resmi, batas foto).
     *
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        $brands = Brand::query()->orderBy('name')->get(['id', 'name']);

        return [
            'brands' => $brands
                ->map(fn (Brand $brand): array => ['value' => $brand->id, 'label' => $brand->name])
                ->all(),
            'categories' => array_map(
                fn (ProductCategory $category): array => ['value' => $category->value, 'label' => $category->label()],
                ProductCategory::cases(),
            ),
            'statuses' => $this->statusOptions(),
            'qcItems' => collect(Product::QC_CHECKLIST)
                ->map(fn (string $label, string $value): array => ['value' => $value, 'label' => $label])
                ->values()
                ->all(),
            'sensorStates' => Product::SENSOR_STATES,
            'maxImages' => (int) config('palugada.products.max_images'),
            'maxPhotoKilobytes' => Product::maxPhotoKilobytes(),
            'appleBrandIds' => $brands
                ->filter(fn (Brand $brand): bool => $brand->isApple())
                ->pluck('id')
                ->values()
                ->all(),
            'appleSeries' => AppleCatalog::series(),
        ];
    }

    /**
     * Pilihan status unit untuk dropdown.
     *
     * @return array<int, array{value: string, label: string}>
     */
    private function statusOptions(): array
    {
        return array_map(
            fn (UnitStatus $status): array => ['value' => $status->value, 'label' => $status->label()],
            UnitStatus::cases(),
        );
    }
}
