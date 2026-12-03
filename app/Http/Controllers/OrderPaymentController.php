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

class OrderPaymentController extends Controller
{
    /**
     * The buyer uploads proof that they paid.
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

        if (! $order->submitProof(PaymentMethod::from((string) $request->validated('method')), $path)) {
            $disk->delete($path);

            return back()->with('status', 'Pesanan ini sudah tidak menunggu pembayaran.');
        }

        return back()->with('status', 'Bukti terkirim. Kasir akan memeriksanya.');
    }

    /**
     * Show a proof to its buyer or to the store's staff, and to nobody else.
     */
    public function show(Request $request, Order $order): StreamedResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User && ($user->isStaff() || $order->user_id === $user->id), 404);

        $disk = Storage::disk(Order::proofDisk());

        abort_if($order->payment_proof === null || ! $disk->exists($order->payment_proof), 404);

        return $disk->response($order->payment_proof, "bukti-{$order->code}", [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
