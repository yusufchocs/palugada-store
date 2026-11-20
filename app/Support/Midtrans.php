<?php

namespace App\Support;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Thin client for Midtrans Snap: opens a payment session for an order and
 * turns what Midtrans reports back into the order's payment status.
 */
class Midtrans
{
    /**
     * Statuses Midtrans uses for a payment that went through.
     *
     * @var list<string>
     */
    private const SUCCESS_STATUSES = ['capture', 'settlement'];

    /**
     * How a failed Midtrans status maps onto the order.
     *
     * @var array<string, OrderStatus>
     */
    private const FAILURE_STATUSES = [
        'deny' => OrderStatus::Failed,
        'failure' => OrderStatus::Failed,
        'cancel' => OrderStatus::Cancelled,
        'expire' => OrderStatus::Expired,
    ];

    /**
     * Determine whether the store has entered its Midtrans keys.
     */
    public function isConfigured(): bool
    {
        return filled(config('services.midtrans.server_key'))
            && filled(config('services.midtrans.client_key'));
    }

    /**
     * Public key the browser hands to snap.js.
     */
    public function clientKey(): string
    {
        return (string) config('services.midtrans.client_key');
    }

    /**
     * Address of the snap.js build matching the configured environment.
     */
    public function snapScriptUrl(): string
    {
        return $this->isProduction()
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    /**
     * Get the Snap token for a pending order, opening the payment session on
     * first use. Returns null when Midtrans is unreachable or refuses.
     */
    public function snapToken(Order $order): ?string
    {
        if (filled($order->midtrans_snap_token)) {
            return $order->midtrans_snap_token;
        }

        $minutesLeft = (int) ceil(now()->diffInSeconds($order->expires_at, absolute: false) / 60);

        if ($minutesLeft < 1) {
            return null;
        }

        try {
            $response = $this->request()->post($this->snapBaseUrl().'/snap/v1/transactions', [
                'transaction_details' => [
                    'order_id' => $order->order_code,
                    'gross_amount' => (int) round((float) $order->amount),
                ],
                'item_details' => [[
                    'id' => (string) $order->product_id,
                    'price' => (int) round((float) $order->amount),
                    'quantity' => 1,
                    'name' => mb_substr($order->product->name.' '.$order->product->variant, 0, 50),
                ]],
                'customer_details' => [
                    'first_name' => $order->recipient_name,
                    'email' => $order->user->email,
                ],
                // Midtrans stops taking payment when the store releases the unit.
                'expiry' => ['unit' => 'minutes', 'duration' => $minutesLeft],
                'callbacks' => ['finish' => route('orders.show', $order)],
            ]);
        } catch (ConnectionException $exception) {
            Log::warning('Midtrans Snap tidak dapat dihubungi.', ['order' => $order->order_code, 'error' => $exception->getMessage()]);

            return null;
        }

        $token = $response->json('token');

        if (! $response->successful() || ! is_string($token) || $token === '') {
            Log::warning('Midtrans menolak membuat sesi Snap.', ['order' => $order->order_code, 'status' => $response->status(), 'body' => $response->json()]);

            return null;
        }

        $order->update(['midtrans_snap_token' => $token]);

        return $token;
    }

    /**
     * Ask Midtrans for the current state of an order's payment and apply it.
     * Covers the gap when the notification webhook cannot reach this server.
     */
    public function sync(Order $order): void
    {
        try {
            $response = $this->request()->get($this->apiBaseUrl().'/v2/'.$order->order_code.'/status');
        } catch (ConnectionException) {
            return;
        }

        /** @var array<string, mixed>|null $status */
        $status = $response->json();

        // Midtrans answers 404 until the buyer has picked a payment method.
        if (! $response->successful() || ! is_array($status) || ! isset($status['transaction_status'])) {
            return;
        }

        $this->apply($order, $status);
    }

    /**
     * Check that a notification really comes from Midtrans.
     *
     * @param  array<string, mixed>  $notification
     */
    public function hasValidSignature(array $notification): bool
    {
        $expected = hash('sha512', implode('', [
            $this->text($notification, 'order_id'),
            $this->text($notification, 'status_code'),
            $this->text($notification, 'gross_amount'),
            (string) config('services.midtrans.server_key'),
        ]));

        return hash_equals($expected, $this->text($notification, 'signature_key'));
    }

    /**
     * Move an order to the state a Midtrans status report describes.
     *
     * @param  array<string, mixed>  $notification
     */
    public function apply(Order $order, array $notification): void
    {
        $status = $this->text($notification, 'transaction_status');
        $paymentMethod = $this->text($notification, 'payment_type') ?: null;
        $transactionId = $this->text($notification, 'transaction_id') ?: null;

        if (in_array($status, self::SUCCESS_STATUSES, true)) {
            // A card "capture" still under fraud review is not money yet.
            if ($status === 'capture' && $this->text($notification, 'fraud_status') === 'challenge') {
                return;
            }

            if ((int) round((float) $this->text($notification, 'gross_amount')) !== (int) round((float) $order->amount)) {
                Log::warning('Nominal pembayaran Midtrans tidak cocok dengan pesanan.', ['order' => $order->order_code]);

                return;
            }

            if (! $order->markPaid($paymentMethod, $transactionId)) {
                Log::warning('Pembayaran masuk untuk pesanan yang unitnya sudah tidak tersedia. Perlu refund manual.', ['order' => $order->order_code]);
            }

            return;
        }

        if (isset(self::FAILURE_STATUSES[$status])) {
            $order->release(self::FAILURE_STATUSES[$status]);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function text(array $payload, string $key): string
    {
        $value = $payload[$key] ?? '';

        return is_scalar($value) ? (string) $value : '';
    }

    private function request(): PendingRequest
    {
        return Http::withBasicAuth((string) config('services.midtrans.server_key'), '')
            ->acceptJson()
            ->asJson()
            ->timeout(10);
    }

    private function isProduction(): bool
    {
        return (bool) config('services.midtrans.is_production');
    }

    private function snapBaseUrl(): string
    {
        return $this->isProduction() ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com';
    }

    private function apiBaseUrl(): string
    {
        return $this->isProduction() ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';
    }
}
