<?php

namespace App\Http\Controllers\Admin;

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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    /**
     * List the catalog with search and status filters.
     */
    public function index(Request $request): Response|RedirectResponse
    {
        $search = trim((string) $request->string('search'));
        $statusStr = strtoupper(trim((string) $request->string('status')));
        $status = UnitStatus::tryFrom($statusStr);

        $products = Product::query()
            ->with('brand:id,name')
            ->when($search !== '', fn ($query) => $query->where(
                fn ($query) => $query
                    ->whereLike('name', "%{$search}%", caseSensitive: false)
                    ->orWhereLike('imei', "%{$search}%", caseSensitive: false)
            ))
            ->when($status instanceof UnitStatus, fn ($query) => $query->where('status', $status))
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Product $product): Product => $product->makeVisible('imei'));

        // Archiving or deleting the only unit on the last page leaves it empty.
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
     * Show the form for entering a new unit.
     */
    public function create(): Response
    {
        return Inertia::render('admin/products/form', [
            'product' => null,
            ...$this->formOptions(),
        ]);
    }

    /**
     * Store a newly entered unit.
     */
    public function store(StoreProductRequest $request): RedirectResponse
    {
        $data = $request->validated();

        /** @var array<int, UploadedFile> $uploads */
        $uploads = $request->file('images', []);

        $product = new Product($this->attributesFrom($data));
        $product->slug = Product::slugFor($data['name'], $data['variant'], $data['imei']);
        $product->created_by_admin = (int) Auth::id();
        $product->save();

        // Each unit keeps its photos in a folder of its own, named by its id.
        $product->images = $this->storeImages($uploads, $product->id);
        $product->save();

        return redirect()
            ->route('admin.products.index')
            ->with('status', "Unit {$product->name} berhasil ditambahkan.");
    }

    /**
     * Show the form for editing an existing unit.
     */
    public function edit(Product $product): Response
    {
        return Inertia::render('admin/products/form', [
            'product' => $product->load('brand:id,name')->makeVisible('imei'),
            ...$this->formOptions(),
        ]);
    }

    /**
     * Update an existing unit, replacing any photo the admin removed.
     */
    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $data = $request->validated();

        /** @var array<int, string> $kept */
        $kept = array_values($data['kept_images'] ?? []);

        /** @var array<int, UploadedFile> $uploads */
        $uploads = $request->file('images', []);

        $removed = array_values(array_diff($product->images, $kept));

        $product->fill($this->attributesFrom($data));
        $product->slug = Product::slugFor($data['name'], $data['variant'], $data['imei'], $product->id);
        // The first photo in this list is the one the catalog shows.
        $product->images = [...$kept, ...$this->storeImages($uploads, $product->id)];
        $product->save();

        // Only after the save: a failed update must not lose any photo.
        $this->deleteImages($removed);

        return redirect()
            ->route('admin.products.index')
            ->with('status', "Unit {$product->name} berhasil diperbarui.");
    }

    /**
     * Toggle whether the unit appears in the home page featured section.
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
     * Book a unit, release it again, or mark it sold, for sales made outside
     * the web. A unit held by a web order is changed through that order.
     */
    public function updateStatus(UpdateProductStatusRequest $request, Product $product): RedirectResponse
    {
        $status = UnitStatus::from((string) $request->validated('status'));

        if ($status !== $product->status && $refusal = $this->heldByOrder($product)) {
            return back()->with('status', $refusal);
        }

        $product->update([
            'status' => $status,
            // A sold unit has left the store, so it stops being featured.
            ...($status === UnitStatus::Sold ? ['is_featured' => false] : []),
        ]);

        return back()->with('status', match ($status) {
            UnitStatus::Booking => "Unit {$product->name} dibooking. Di katalog tertulis Tidak Ready.",
            UnitStatus::Sold => "Unit {$product->name} ditandai terjual.",
            UnitStatus::Available => "Unit {$product->name} tersedia lagi di katalog.",
        });
    }

    /**
     * Archive a unit: it is marked as sold and leaves the storefront, but its
     * record and photos are kept.
     */
    public function archive(Product $product): RedirectResponse
    {
        if ($refusal = $this->heldByOrder($product)) {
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
     * Delete a unit and its photos for good. The request carries a typed
     * confirmation, so a stray click cannot do this.
     */
    public function destroy(DestroyProductRequest $request, Product $product): RedirectResponse
    {
        if ($refusal = $this->heldByOrder($product)) {
            return back()->with('status', $refusal);
        }

        $photos = $product->images;
        $directory = $product->imagesDirectory();

        // The record goes first: if that fails, the photos must survive.
        $product->delete();

        $this->deleteImages($photos);
        Storage::disk(Product::imagesDisk())->deleteDirectory($directory);

        return back(fallback: route('admin.products.index'))
            ->with('status', "Unit {$product->name} dihapus permanen.");
    }

    /**
     * Why the unit's stock state cannot be changed here, if an order holds it.
     */
    private function heldByOrder(Product $product): ?string
    {
        $order = Order::holding($product);

        return $order
            ? "Unit {$product->name} ada di pesanan {$order->code}. Batalkan pesanan itu dulu di Meja Kasir."
            : null;
    }

    /**
     * Map validated input onto the model's own attributes.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributesFrom(array $data): array
    {
        $attributes = [
            'brand_id' => $data['brand_id'],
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
            'is_featured' => $data['status'] !== UnitStatus::Sold->value && $data['is_featured'],
            'status' => $data['status'],
        ];

        // The form has no such field, so an edit must leave the stored value alone.
        if (array_key_exists('is_hidden', $data)) {
            $attributes['is_hidden'] = $data['is_hidden'] ?? false;
        }

        return $attributes;
    }

    /**
     * Store a single image file for a product.
     */
    private function storeImage(UploadedFile $upload, int $productId): string
    {
        $disk = Storage::disk(Product::imagesDisk());
        $basePath = (string) config('palugada.products.images_base_path');
        $directory = trim($basePath, '/').'/'.$productId;

        return (string) $disk->putFileAs(
            $directory,
            $upload,
            Str::uuid7()->toString().'.'.($upload->extension() ?: 'webp'),
        );
    }

    /**
     * Store multiple image files for a product.
     *
     * @param  array<int, UploadedFile>  $uploads
     * @return array<int, string>
     */
    private function storeImages(array $uploads, int $productId): array
    {
        return array_map(
            fn (UploadedFile $upload): string => $this->storeImage($upload, $productId),
            array_values($uploads),
        );
    }

    /**
     * Remove photos that are no longer attached to any unit.
     *
     * @param  array<int, string>  $paths
     */
    private function deleteImages(array $paths): void
    {
        if ($paths === []) {
            return;
        }

        Storage::disk(Product::imagesDisk())->delete($paths);
    }

    /**
     * Option lists shared by the create and edit forms.
     *
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'brands' => $this->brandOptions(),
            'statuses' => $this->statusOptions(),
            'qcItems' => collect(Product::QC_CHECKLIST)
                ->map(fn (string $label, string $value): array => ['value' => $value, 'label' => $label])
                ->values()
                ->all(),
            'sensorStates' => Product::SENSOR_STATES,
            'maxImages' => (int) config('palugada.products.max_images'),
            'maxPhotoKilobytes' => Product::maxPhotoKilobytes(),
            'appleBrandIds' => Brand::query()->get(['id', 'name'])
                ->filter(fn (Brand $brand): bool => $brand->isApple())
                ->pluck('id')
                ->values()
                ->all(),
            'appleSeries' => AppleCatalog::series(),
        ];
    }

    /**
     * @return array<int, array{value: int, label: string}>
     */
    private function brandOptions(): array
    {
        return Brand::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Brand $brand): array => ['value' => $brand->id, 'label' => $brand->name])
            ->all();
    }

    /**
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
