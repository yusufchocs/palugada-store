<?php

namespace App\Http\Controllers\Cashier;

use App\Enums\OrderCanceller;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cashier\RejectPaymentRequest;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    /** Shown when someone else acted on the order, or a newer proof arrived. */
    private const STALE = 'Pesanan sudah berubah sejak halaman dibuka. Periksa lagi datanya.';

    /**
     * Accept the payment, after checking the money really arrived.
     */
    public function approve(Request $request, Order $order): RedirectResponse
    {
        $request->validate(['proof_key' => ['required', 'string']]);

        /** @var User $staff */
        $staff = $request->user();

        return back()->with('status', $order->approvePayment($staff, (string) $request->string('proof_key'))
            ? "Pembayaran {$order->code} diterima. Unit menunggu diambil."
            : self::STALE);
    }

    public function reject(RejectPaymentRequest $request, Order $order): RedirectResponse
    {
        $rejected = $order->rejectPayment(
            (string) $request->validated('reason'),
            (string) $request->validated('proof_key'),
        );

        return back()->with('status', $rejected
            ? "Bukti {$order->code} ditolak. Pembeli bisa mengunggah ulang."
            : self::STALE);
    }

    /**
     * The buyer collected the units at the store.
     */
    public function complete(Order $order): RedirectResponse
    {
        return back()->with('status', $order->complete()
            ? "Pesanan {$order->code} selesai."
            : self::STALE);
    }

    /**
     * The store ends an unpaid order, for example when the buyer asks to in
     * the chat.
     */
    public function cancel(Order $order): RedirectResponse
    {
        return back()->with('status', $order->cancel(OrderCanceller::Staff)
            ? "Pesanan {$order->code} dibatalkan. Unitnya tersedia lagi."
            : 'Pesanan ini sudah tidak bisa dibatalkan.');
    }
}
