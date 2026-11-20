<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\UnitStatus;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Order;
use App\Models\Product;
use App\Support\Cart;
use App\Support\Midtrans;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    /**
     * Turn the cart into a booking and hold the unit.
     */
    public function store(StoreOrderRequest $request, Cart $cart): RedirectResponse
    {
        $queued = $cart->product();

        if ($queued === null) {
            return redirect()
                ->route('products.index')
                ->with('status', 'Keranjang Anda kosong.');
        }

        $userId = (int) $request->user()->id;

        try {
            $order = DB::transaction(function () use ($request, $queued, $userId): ?Order {
                $product = Product::query()
                    ->whereKey($queued->id)
                    ->lockForUpdate()
                    ->first();

                if ($product === null || ! $product->status->isPurchasable()) {
                    return null;
                }

                $fulfillmentMethod = $request->enum('fulfillment_method', OrderType::class)
                    ?? ($request->input('order_type') === 'shipping' ? OrderType::Delivery : OrderType::StorePickup);

                $recipientName = $request->validated('recipient_name')
                    ?? $request->input('shipping_address.recipient_name')
                    ?? $request->user()->name;

                $recipientPhone = $request->validated('recipient_phone')
                    ?? $request->input('shipping_address.phone')
                    ?? $request->user()->phone
                    ?? '-';

                $deliveryAddress = $request->validated('delivery_address');
                if (! $deliveryAddress && $request->has('shipping_address')) {
                    $addr = $request->input('shipping_address');
                    if (is_array($addr)) {
                        $deliveryAddress = implode(', ', array_filter([
                            $addr['address'] ?? null,
                            $addr['city'] ?? null,
                            $addr['province'] ?? null,
                            $addr['postal_code'] ?? null,
                        ]));
                    }
                }

                $order = Order::create([
                    'order_code' => Order::generateOrderCode(),
                    'user_id' => $userId,
                    'product_id' => $product->id,
                    'amount' => $product->selling_price,
                    'fulfillment_method' => $fulfillmentMethod,
                    'pickup_verification_code' => $fulfillmentMethod === OrderType::StorePickup
                        ? Order::generatePickupCode()
                        : null,
                    'recipient_name' => $recipientName,
                    'recipient_phone' => $recipientPhone,
                    'delivery_address' => $fulfillmentMethod === OrderType::StorePickup ? null : $deliveryAddress,
                    'payment_status' => OrderStatus::Pending,
                ]);

                $product->update(['status' => UnitStatus::Booking]);

                return $order;
            });
        } catch (UniqueConstraintViolationException) {
            $order = null;
        }

        if ($order === null) {
            $cart->clear();

            return redirect()
                ->route('products.index')
                ->with('status', 'Maaf, unit ini baru saja dibooking pembeli lain.');
        }

        $cart->clear();

        return redirect()->route('orders.show', $order);
    }

    /**
     * Show a booking with its invoice summary and WhatsApp confirmation link.
     */
    public function show(Request $request, Order $order, Midtrans $midtrans): Response
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        // The webhook cannot always reach this server (local development, a
        // dropped call), so a pending order is checked against Midtrans here.
        if ($order->payment_status === OrderStatus::Pending && $midtrans->isConfigured() && filled($order->midtrans_snap_token)) {
            $midtrans->sync($order);
        }

        if ($order->holdHasLapsed()) {
            $order->release(OrderStatus::Expired);
        }

        $snapToken = $order->payment_status === OrderStatus::Pending && $midtrans->isConfigured()
            ? $midtrans->snapToken($order)
            : null;

        $order->unsetRelations()->load(['product.brand:id,name']);

        return Inertia::render('orders/show', [
            'payment' => [
                'enabled' => $midtrans->isConfigured(),
                'snap_token' => $snapToken,
                'client_key' => $midtrans->isConfigured() ? $midtrans->clientKey() : null,
                'snap_script_url' => $midtrans->snapScriptUrl(),
            ],
            'order' => [
                ...$order->toArray(),
                'status_label' => $order->payment_status->label(),
                'order_type_label' => $order->fulfillment_method->label(),
                'whatsapp_url' => $order->payment_status === OrderStatus::Pending
                    ? null
                    : $order->whatsappConfirmationUrl(),
            ],
            'store' => config('palugada.store'),
        ]);
    }
}
