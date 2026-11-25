<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Product;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class CatalogController extends Controller
{
    /**
     * Sort keys the catalog accepts, mapped to their column and direction.
     *
     * @var array<string, array{0: string, 1: string}>
     */
    private const SORTS = [
        'newest' => ['created_at', 'desc'],
        'price_asc' => ['price_min', 'asc'],
        'price_desc' => ['price_max', 'desc'],
    ];

    /**
     * Browse every unit that is still for sale.
     */
    public function index(Request $request): Response
    {
        $brandSlug = trim((string) $request->string('brand'));
        $storage = trim((string) $request->string('storage'));
        $minPrice = $request->integer('min_price') ?: null;
        $maxPrice = $request->integer('max_price') ?: null;
        $sort = array_key_exists((string) $request->string('sort'), self::SORTS)
            ? (string) $request->string('sort')
            : 'newest';

        [$column, $direction] = self::SORTS[$sort];

        $products = Product::query()
            ->available()
            ->where('is_hidden', false)
            ->with('brand:id,name,slug')
            // "android" is not a brand: it means every phone that is not Apple's.
            ->when($brandSlug !== '', fn (Builder $query) => $query->whereHas(
                'brand',
                fn (Builder $brand) => $brandSlug === 'android'
                    ? $brand->where('slug', '!=', 'apple')
                    : $brand->where('slug', $brandSlug),
            ))
            ->when($storage !== '', fn (Builder $query) => $query->where('variant', 'like', "%{$storage}%"))
            // A unit matches when its price range overlaps the buyer's budget.
            ->when($minPrice !== null, fn (Builder $query) => $query->where('price_max', '>=', $minPrice))
            ->when($maxPrice !== null, fn (Builder $query) => $query->where('price_min', '<=', $maxPrice))
            ->orderBy($column, $direction)
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('products/index', [
            'products' => $products,
            'brands' => Brand::query()
                ->whereHas('products', fn (Builder $query) => $query->available())
                ->orderBy('name')
                ->get(['id', 'name', 'slug']),
            'storageOptions' => Product::query()
                ->available()
                ->distinct()
                ->orderBy('variant')
                ->pluck('variant'),
            'filters' => [
                'brand' => $brandSlug !== '' ? $brandSlug : null,
                'storage' => $storage !== '' ? $storage : null,
                'min_price' => $minPrice,
                'max_price' => $maxPrice,
                'sort' => $sort,
            ],
        ]);
    }

    /**
     * Show one unit with its gallery, QC results and warranty terms.
     */
    public function show(Product $product): Response
    {
        if ($product->status->isLocked() || $product->is_hidden) {
            throw new NotFoundHttpException;
        }

        return Inertia::render('products/show', [
            'product' => $product->load('brand:id,name,slug'),
            'relatedProducts' => Product::query()
                ->available()
                ->where('is_hidden', false)
                ->whereBelongsTo($product->brand)
                ->whereKeyNot($product->id)
                ->with('brand:id,name')
                ->take(4)
                ->get(),
        ]);
    }
}
