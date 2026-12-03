<?php

namespace App\Http\Controllers;

use App\Enums\UnitStatus;
use App\Models\Brand;
use App\Models\Product;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class CatalogController extends Controller
{
    /**
     * Browse the units on the storefront, newest first.
     */
    public function index(Request $request): Response
    {
        $brandSlug = trim((string) $request->string('brand'));
        $storage = trim((string) $request->string('storage'));
        $search = trim((string) $request->string('search'));
        $readyOnly = $request->boolean('ready');

        $products = Product::query()
            ->listed()
            ->with('brand:id,name,slug')
            // "android" is not a brand: it means every phone that is not Apple's.
            ->when($brandSlug !== '', fn (Builder $query) => $query->whereHas(
                'brand',
                fn (Builder $brand) => $brandSlug === 'android'
                    ? $brand->where('slug', '!=', 'apple')
                    : $brand->where('slug', $brandSlug),
            ))
            // Match the whole size: "8 GB" must not also find "128 GB".
            ->when($storage !== '', fn (Builder $query) => $query->where(
                fn (Builder $variant) => $variant
                    ->where('variant', $storage)
                    ->orWhere('variant', 'like', "{$storage} · %"),
            ))
            ->when($search !== '', fn (Builder $query) => $query->whereLike('name', "%{$search}%", caseSensitive: false))
            ->when($readyOnly, fn (Builder $query) => $query->where('status', UnitStatus::Available))
            ->latest('created_at')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('products/index', [
            'products' => $products,
            'brands' => Brand::query()
                ->whereHas('products', fn (Builder $query) => $query->listed())
                ->orderBy('name')
                ->get(['id', 'name', 'slug']),
            'storageOptions' => $this->storageOptions(),
            'filters' => [
                'brand' => $brandSlug !== '' ? $brandSlug : null,
                'storage' => $storage !== '' ? $storage : null,
                'search' => $search !== '' ? $search : null,
                'ready' => $readyOnly,
            ],
        ]);
    }

    /**
     * Show one unit with its gallery, QC results and warranty terms.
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
                ->whereKeyNot($product->id)
                ->with('brand:id,name')
                ->take(4)
                ->get(),
        ]);
    }

    /**
     * The storage sizes in stock, smallest first.
     *
     * @return list<string>
     */
    private function storageOptions(): array
    {
        return array_values(
            Product::query()
                ->listed()
                ->pluck('variant')
                ->map(fn (string $variant): string => Str::before($variant, ' · '))
                ->unique()
                ->sortBy(fn (string $size): int => $this->gigabytes($size))
                ->all(),
        );
    }

    /**
     * The last size named in a label, so "8 GB / 256 GB" sorts by its storage.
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
