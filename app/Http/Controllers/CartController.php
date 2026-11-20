<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Support\Cart;
use Illuminate\Http\RedirectResponse;

class CartController extends Controller
{
    /**
     * Queue a unit for checkout. Guests are sent to login first and land back
     * here through the "intended" redirect.
     */
    public function store(Product $product, Cart $cart): RedirectResponse
    {
        if (! $product->status->isPurchasable()) {
            return back()->with('status', 'Maaf, unit ini sudah tidak tersedia.');
        }

        $cart->put($product);

        return redirect()->route('checkout.show');
    }

    /**
     * Empty the cart.
     */
    public function destroy(Cart $cart): RedirectResponse
    {
        $cart->clear();

        return redirect()
            ->route('products.index')
            ->with('status', 'Keranjang dikosongkan.');
    }
}
