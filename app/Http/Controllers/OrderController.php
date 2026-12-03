<?php

namespace App\Http\Controllers;

use App\Enums\OrderCanceller;
use App\Models\Order;
use App\Models\Product;
use App\Support\PaymentInfo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * PESANAN MILIK PEMBELI
 *
 * URL:
 *  GET   /pesanan/{kode}       → show   : halaman pesanan dan pembayaran
 *  PATCH /pesanan/{kode}/batal → cancel : pembeli membatalkan pesanannya
 *
 * Pembeli hanya bisa membuka pesanannya sendiri. Pesanan orang lain dijawab
 * 404 (tidak ditemukan), bukan 403, supaya orang tidak bisa menebak-nebak
 * kode pesanan mana yang benar-benar ada.
 */
class OrderController extends Controller
{
    /**
     * Halaman pesanan: status, form pembayaran, rincian unit, alamat toko.
     */
    public function show(Request $request, Order $order): Response
    {
        $this->ensureOwnOrder($request, $order);

        return Inertia::render('orders/show', [
            'order' => $order->load('items')->summary(),
            'payment' => PaymentInfo::forBuyer(),
            'maxProofKilobytes' => Product::maxPhotoKilobytes(),
        ]);
    }

    /**
     * Pembeli membatalkan pesanan. Hanya bisa selama belum membayar.
     */
    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $this->ensureOwnOrder($request, $order);

        $cancelled = $order->cancel(OrderCanceller::Buyer);

        return back()->with('status', $cancelled
            ? "Pesanan {$order->code} dibatalkan."
            : 'Pesanan ini sudah tidak bisa dibatalkan.');
    }

    /**
     * Hentikan dengan 404 kalau pesanan bukan milik pembeli yang login.
     */
    private function ensureOwnOrder(Request $request, Order $order): void
    {
        abort_unless($order->user_id === $request->user()?->id, 404);
    }
}
