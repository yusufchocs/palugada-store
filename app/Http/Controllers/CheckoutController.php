<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Models\User;
use App\Support\Cart;
use App\Support\Checkout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * CHECKOUT (khusus pembeli)
 *
 * URL:
 *  GET  /checkout → create : tampilkan ringkasan pesanan sebelum dibuat
 *  POST /checkout → store  : buat pesanan dari isi keranjang
 *
 * Seluruh aturan pembuatan pesanan ada di App\Support\Checkout.
 */
class CheckoutController extends Controller
{
    /**
     * Tampilkan halaman checkout.
     *
     * Kalau keranjang kosong atau ada unit yang sudah tidak bisa dibeli,
     * pembeli dikembalikan ke halaman keranjang.
     */
    public function create(Request $request): Response|RedirectResponse
    {
        /** @var User $buyer */
        $buyer = $request->user();
        $cart = Cart::summary($buyer);

        if (! $cart['ready']) {
            // Pesan penolakan dari checkout sebelumnya harus tetap sampai ke
            // halaman keranjang, jadi pesan flash diteruskan sekali lagi.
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
     * Buat pesanan, lalu arahkan pembeli ke halaman pembayaran pesanan itu.
     *
     * Kalau ada syarat yang tidak terpenuhi, Checkout::place() melempar error
     * validasi dan pembeli kembali ke halaman sebelumnya dengan pesannya.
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
