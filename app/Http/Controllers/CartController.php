<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    /**
     * Show the buyer's cart.
     */
    public function index(Request $request): Response
    {
        return Inertia::render('cart/index', self::contents($this->buyer($request)));
    }

    /**
     * Put a unit in the cart. This does not reserve it; checkout does.
     */
    public function store(Request $request, Product $product): RedirectResponse
    {
        if (! $product->isBuyable()) {
            return back()->with('status', "{$product->name} sedang tidak bisa dibeli.");
        }

        $this->buyer($request)->cart()->syncWithoutDetaching([$product->id]);

        return back()->with('status', "{$product->name} masuk keranjang.");
    }

    public function destroy(Request $request, int $product): RedirectResponse
    {
        $this->buyer($request)->cart()->detach($product);

        return back()->with('status', 'Unit dihapus dari keranjang.');
    }

    /**
     * The cart as shown on the cart and checkout pages. The total only counts
     * units that can still be bought.
     *
     * @return array{items: Collection<int, array{id: int, name: string, slug: string, variant: string, price: int|null, image: string|null, buyable: bool}>, total: int, ready: bool}
     */
    public static function contents(User $buyer): array
    {
        $products = $buyer->cart()->orderByPivot('created_at')->orderBy('products.id')->get();

        return [
            'items' => $products->map(fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'variant' => $product->variant,
                'price' => $product->price,
                'image' => $product->image_urls[0] ?? null,
                'buyable' => $product->isBuyable(),
            ])->values(),
            'total' => (int) $products->filter->isBuyable()->sum('price'),
            'ready' => $products->isNotEmpty() && $products->every->isBuyable(),
        ];
    }

    private function buyer(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
