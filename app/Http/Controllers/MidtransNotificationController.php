<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Support\Midtrans;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MidtransNotificationController extends Controller
{
    /**
     * Receive a payment status notification from Midtrans. The call carries no
     * session, so the signature is what proves where it came from.
     */
    public function __invoke(Request $request, Midtrans $midtrans): JsonResponse
    {
        /** @var array<string, mixed> $notification */
        $notification = $request->all();

        abort_unless($midtrans->isConfigured() && $midtrans->hasValidSignature($notification), 403);

        $order = Order::query()
            ->where('order_code', (string) $request->string('order_id'))
            ->first();

        // Midtrans retries anything but a 2xx, and an order it invented will
        // never appear, so an unknown order is acknowledged and dropped.
        if ($order !== null) {
            $midtrans->apply($order, $notification);
        }

        return response()->json(['received' => true]);
    }
}
