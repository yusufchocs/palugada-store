<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Models\User;
use App\Support\Checkout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CheckoutController extends Controller
{
    /**
     * Show the order about to be placed.
     */
    public function create(Request $request): Response|RedirectResponse
    {
        /** @var User $buyer */
        $buyer = $request->user();
        $cart = CartController::contents($buyer);

        if (! $cart['ready']) {
            // A refused order lands here first; its reason must reach the cart.
            $request->session()->reflash();

            return redirect()->route('cart.index');
        }

        return Inertia::render('checkout', [
            ...$cart,
            'phone' => $buyer->phone,
            'paymentHours' => (int) config('palugada.orders.payment_hours'),
        ]);
    }

    /**
     * Place the order.
     */
    public function store(CheckoutRequest $request, Checkout $checkout): RedirectResponse
    {
        /** @var User $buyer */
        $buyer = $request->user();
        $order = $checkout->place($buyer, (int) $request->validated('total'));

        return redirect()
            ->route('orders.show', $order)
            ->with('status', "Pesanan {$order->code} dibuat.");
    }
}
