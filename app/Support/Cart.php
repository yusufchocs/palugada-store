<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Contracts\Session\Session;

/**
 * The cart holds at most one unit, because every listing is a single physical
 * phone. Adding a second unit replaces the first.
 */
class Cart
{
    /**
     * Session key holding the queued product id.
     */
    private const SESSION_KEY = 'cart.product_id';

    public function __construct(private Session $session) {}

    /**
     * Queue a unit for checkout.
     */
    public function put(Product $product): void
    {
        $this->session->put(self::SESSION_KEY, $product->id);
    }

    /**
     * Forget whatever is queued.
     */
    public function clear(): void
    {
        $this->session->forget(self::SESSION_KEY);
    }

    /**
     * The queued unit, or null when the cart is empty.
     */
    public function product(): ?Product
    {
        $productId = $this->session->get(self::SESSION_KEY);

        if (! is_int($productId)) {
            return null;
        }

        return Product::with('brand:id,name')->find($productId);
    }

    /**
     * The queued unit, but only while it can still be bought.
     */
    public function purchasableProduct(): ?Product
    {
        $product = $this->product();

        if ($product === null) {
            return null;
        }

        if (! $product->status->isPurchasable()) {
            $this->clear();

            return null;
        }

        return $product;
    }
}
