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
 * A buyer's own orders. Someone else's order answers "not found", so order
 * codes cannot be probed.
 */
class OrderController extends Controller
{
    public function show(Request $request, Order $order): Response
    {
        $this->ensureOwn($request, $order);

        return Inertia::render('orders/show', [
            'order' => $order->load('items')->summary(),
            'payment' => PaymentInfo::forBuyer(),
            'maxProofKilobytes' => Product::maxPhotoKilobytes(),
        ]);
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $this->ensureOwn($request, $order);

        return back()->with('status', $order->cancel(OrderCanceller::Buyer)
            ? "Pesanan {$order->code} dibatalkan."
            : 'Pesanan ini sudah tidak bisa dibatalkan.');
    }

    private function ensureOwn(Request $request, Order $order): void
    {
        abort_unless($order->user_id === $request->user()?->id, 404);
    }
}
