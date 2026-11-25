<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UnitStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Http\Requests\Admin\UpdateProductStatusRequest;
use App\Models\Admin;
use App\Models\Brand;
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
    public function index(Request $request): Response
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

        /** @var UploadedFile|null $mainImageFile */
        $mainImageFile = $request->file('main_image_file');

        /** @var array<int, UploadedFile> $galleryFiles */
        $galleryFiles = $request->file('gallery_files', []);

        /** @var array<int, UploadedFile> $legacyImages */
        $legacyImages = $request->file('images', []);
        if ($legacyImages !== []) {
            if ($mainImageFile === null && isset($legacyImages[0])) {
                $mainImageFile = array_shift($legacyImages);
            }
            $galleryFiles = array_merge($galleryFiles, $legacyImages);
        }

        $product = new Product($this->attributesFrom($data));
        $product->slug = Product::slugFor($data['name'], $data['variant'], $data['imei']);
        $admin = Auth::guard('admin')->user();
        $product->created_by_admin = $admin instanceof Admin ? $admin->id : null;
        $product->save();

        // Store images in a per-device folder: products/{id}/
        if ($mainImageFile !== null) {
            $product->main_image = $this->storeImage($mainImageFile, $product->id);
        }

        if ($galleryFiles !== []) {
            $product->gallery_images = $this->storeImages($galleryFiles, $product->id);
        }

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
            'product' => $product->load('brand:id,name')->makeVisible(['imei', 'cost_price']),
            ...$this->formOptions(),
        ]);
    }

    /**
     * Update an existing unit, replacing any photo the admin removed.
     */
    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $data = $request->validated();

        /** @var UploadedFile|null $mainImageFile */
        $mainImageFile = $request->file('main_image_file');

        /** @var array<int, string> $kept */
        $kept = $data['kept_gallery_images'] ?? $data['kept_images'] ?? [];

        /** @var array<int, UploadedFile> $newGalleryFiles */
        $newGalleryFiles = $request->file('gallery_files', []);

        /** @var array<int, UploadedFile> $legacyImages */
        $legacyImages = $request->file('images', []);
        if ($legacyImages !== []) {
            if ($mainImageFile === null && $kept === [] && isset($legacyImages[0])) {
                $mainImageFile = array_shift($legacyImages);
            }
            $newGalleryFiles = array_merge($newGalleryFiles, $legacyImages);
        }

        $allOld = $product->images;
        $removed = array_values(array_diff($allOld, $kept));

        $product->fill($this->attributesFrom($data));
        $product->slug = Product::slugFor($data['name'], $data['variant'], $data['imei']);

        // Handle main image replacement
        if ($mainImageFile !== null) {
            if ($product->main_image !== null && ! in_array($product->main_image, $kept, true)) {
                $this->deleteImages([$product->main_image]);
            }
            $product->main_image = $this->storeImage($mainImageFile, $product->id);
            $product->gallery_images = [...$kept, ...$this->storeImages($newGalleryFiles, $product->id)];
        } else {
            // Pick main image from kept images if old main was removed
            if ($product->main_image === null || ! in_array($product->main_image, $kept, true)) {
                $product->main_image = array_shift($kept);
            } else {
                $kept = array_values(array_diff($kept, [$product->main_image]));
            }
            $product->gallery_images = [...$kept, ...$this->storeImages($newGalleryFiles, $product->id)];
        }

        $product->save();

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
        $product->update(['is_featured' => ! $product->is_featured]);

        return back()->with('status', $product->is_featured
            ? "Unit {$product->name} ditandai sebagai unggulan."
            : "Unit {$product->name} dikeluarkan dari unggulan.");
    }

    /**
     * Book a unit for a buyer, release it again, or mark it sold. Buyers
     * cannot do this themselves; they arrange it with the store on WhatsApp.
     */
    public function updateStatus(UpdateProductStatusRequest $request, Product $product): RedirectResponse
    {
        $status = UnitStatus::from((string) $request->validated('status'));

        $product->update(['status' => $status]);

        return back()->with('status', match ($status) {
            UnitStatus::Booking => "Unit {$product->name} dibooking dan disembunyikan dari katalog.",
            UnitStatus::Sold => "Unit {$product->name} ditandai terjual.",
            UnitStatus::Available => "Unit {$product->name} tersedia lagi di katalog.",
        });
    }

    /**
     * Archive a unit (mark as sold). Units are never deleted.
     */
    public function destroy(Product $product): RedirectResponse
    {
        $product->update([
            'status' => UnitStatus::Sold,
            'is_featured' => false,
        ]);

        return redirect()
            ->route('admin.products.index')
            ->with('status', "Unit {$product->name} diarsipkan.");
    }

    /**
     * Map validated input onto the model's own attributes.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributesFrom(array $data): array
    {
        return [
            'brand_id' => $data['brand_id'],
            'name' => $data['name'],
            'imei' => $data['imei'],
            'variant' => $data['variant'],
            'cost_price' => $data['cost_price'],
            'price_min' => $data['price_min'],
            'price_max' => $data['price_max'],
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
            'is_featured' => $data['is_featured'],
            'is_hidden' => $data['is_hidden'] ?? false,
            'status' => $data['status'],
        ];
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
