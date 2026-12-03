<?php

namespace App\Http\Controllers\Cashier;

use App\Enums\OrderCanceller;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cashier\RejectPaymentRequest;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * AKSI KASIR TERHADAP PESANAN (kasir dan pemilik)
 *
 * URL (semua diawali /kasir/pesanan/{kode}):
 *  PATCH /terima  → approve  : terima pembayaran   (PAYMENT_REVIEW → PAID)
 *  PATCH /tolak   → reject   : tolak bukti bayar   (PAYMENT_REVIEW → PENDING_PAYMENT)
 *  PATCH /selesai → complete : unit sudah diambil  (PAID → COMPLETED)
 *  PATCH /batal   → cancel   : batalkan pesanan    (PENDING_PAYMENT → CANCELLED)
 *
 * Controller ini hanya meneruskan perintah ke model Order. Semua aturan
 * perubahan status ada di app/Models/Order.php.
 */
class OrderController extends Controller
{
    /** Pesan kalau pesanan sudah diubah orang lain, atau ada bukti baru, sejak halaman dibuka. */
    private const STALE = 'Pesanan sudah berubah sejak halaman dibuka. Periksa lagi datanya.';

    /**
     * Terima pembayaran, setelah kasir memastikan uangnya benar-benar masuk.
     */
    public function approve(Request $request, Order $order): RedirectResponse
    {
        $request->validate(['proof_key' => ['required', 'string']]);

        /** @var User $staff */
        $staff = $request->user();

        $approved = $order->approvePayment($staff, (string) $request->string('proof_key'));

        return back()->with('status', $approved
            ? "Pembayaran {$order->code} diterima. Unit menunggu diambil."
            : self::STALE);
    }

    /**
     * Tolak bukti bayar dengan alasan. Pembeli bisa mengunggah ulang.
     */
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
     * Pembeli sudah mengambil unitnya di toko.
     */
    public function complete(Order $order): RedirectResponse
    {
        $completed = $order->complete();

        return back()->with('status', $completed
            ? "Pesanan {$order->code} selesai."
            : self::STALE);
    }

    /**
     * Toko membatalkan pesanan yang belum dibayar, misalnya karena pembeli
     * memintanya lewat chat.
     */
    public function cancel(Order $order): RedirectResponse
    {
        $cancelled = $order->cancel(OrderCanceller::Staff);

        return back()->with('status', $cancelled
            ? "Pesanan {$order->code} dibatalkan. Unitnya tersedia lagi."
            : 'Pesanan ini sudah tidak bisa dibatalkan.');
    }
}
