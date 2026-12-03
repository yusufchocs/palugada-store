<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Http\Requests\SubmitPaymentRequest;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * BUKTI PEMBAYARAN
 *
 * URL:
 *  POST /pesanan/{kode}/bukti → store : pembeli mengunggah bukti bayar
 *  GET  /pesanan/{kode}/bukti → show  : menampilkan file bukti
 *
 * File bukti disimpan PRIVAT di storage/app/private/payment-proofs/{id}/,
 * karena bisa memuat data rekening. File itu tidak bisa dibuka langsung lewat
 * URL publik, hanya lewat method show() yang memeriksa hak aksesnya.
 */
class OrderPaymentController extends Controller
{
    /**
     * Pembeli mengunggah bukti bayar.
     *
     * Alur:
     *  1. Pastikan pesanan milik pembeli ini.
     *  2. Simpan file bukti dengan nama acak.
     *  3. Ubah status pesanan menjadi PAYMENT_REVIEW lewat Order::submitProof().
     *  4. Kalau gagal (pesanan sudah tidak menunggu bayar), hapus lagi file tadi.
     */
    public function store(SubmitPaymentRequest $request, Order $order): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()?->id, 404);

        /** @var UploadedFile $upload */
        $upload = $request->file('proof');
        $disk = Storage::disk(Order::proofDisk());

        $path = (string) $disk->putFileAs(
            'payment-proofs/'.$order->id,
            $upload,
            Str::uuid7()->toString().'.'.($upload->extension() ?: 'webp'),
        );

        $method = PaymentMethod::from((string) $request->validated('method'));

        if (! $order->submitProof($method, $path)) {
            $disk->delete($path);

            return back()->with('status', 'Pesanan ini sudah tidak menunggu pembayaran.');
        }

        return back()->with('status', 'Bukti terkirim. Kasir akan memeriksanya.');
    }

    /**
     * Tampilkan file bukti. Hanya untuk pembeli pemilik pesanan dan staf toko
     * (kasir atau pemilik). Orang lain mendapat 404.
     */
    public function show(Request $request, Order $order): StreamedResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User && ($user->isStaff() || $order->user_id === $user->id), 404);

        $disk = Storage::disk(Order::proofDisk());

        abort_if($order->payment_proof === null || ! $disk->exists($order->payment_proof), 404);

        return $disk->response($order->payment_proof, "bukti-{$order->code}", [
            // Jangan disimpan di cache browser atau proxy.
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
