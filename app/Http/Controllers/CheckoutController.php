<?php

namespace App\Http\Controllers;

use App\Enums\OrderType;
use App\Support\Cart;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class CheckoutController extends Controller
{
    /**
     * Show the cart with the fulfillment options.
     */
    public function show(Cart $cart): Response|RedirectResponse
    {
        $product = $cart->purchasableProduct();

        if ($product === null) {
            return redirect()
                ->route('products.index')
                ->with('status', 'Keranjang Anda kosong atau unit sudah dibooking orang lain.');
        }

        $types = array_map(
            fn (OrderType $type): array => [
                'value' => $type->value,
                'label' => $type->label(),
                'requires_address' => $type->requiresShippingAddress(),
            ],
            OrderType::cases(),
        );

        return Inertia::render('checkout', [
            'product' => $product,
            'orderTypes' => $types,
            'fulfillmentMethods' => $types,
            'store' => config('palugada.store'),
        ]);
    }
}
