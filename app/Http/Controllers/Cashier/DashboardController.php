<?php

namespace App\Http\Controllers\Cashier;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Inertia;
use Inertia\Response;

/**
 * MEJA KASIR (kasir dan pemilik)
 *
 * URL: GET /kasir
 *
 * Pesanan dikelompokkan sesuai yang perlu dikerjakan lebih dulu:
 *  1. review  : bukti bayar yang harus dicek       (PAYMENT_REVIEW)
 *  2. ready   : sudah lunas, menunggu diambil      (PAID)
 *  3. pending : belum dibayar                      (PENDING_PAYMENT)
 *  4. history : 20 pesanan terakhir yang selesai atau batal
 *
 * Di kelompok 1-3, yang paling lama menunggu ada di paling atas.
 */
class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('cashier/dashboard', [
            'review' => $this->orders(
                Order::query()->where('status', OrderStatus::PaymentReview)->oldest('proof_uploaded_at')->oldest('id'),
            ),
            'ready' => $this->orders(
                Order::query()->where('status', OrderStatus::Paid)->oldest('paid_at')->oldest('id'),
            ),
            'pending' => $this->orders(
                Order::query()->where('status', OrderStatus::PendingPayment)->oldest()->oldest('id'),
            ),
            'history' => $this->orders(
                Order::query()
                    ->whereIn('status', [OrderStatus::Completed, OrderStatus::Cancelled])
                    ->latest('updated_at')
                    ->latest('id')
                    ->limit(20),
            ),
        ]);
    }

    /**
     * Ambil pesanan dari query, lalu tambahkan data pembeli (supaya kasir tahu
     * siapa yang harus dihubungi) dan nama kasir yang menerima pembayaran.
     *
     * @param  Builder<Order>  $query
     * @return list<array<string, mixed>>
     */
    private function orders(Builder $query): array
    {
        $orders = $query->with(['items', 'user:id,name,email,phone', 'confirmer:id,name'])->get();

        return array_values($orders->map(fn (Order $order): array => [
            ...$order->summary(),
            'buyer' => $order->user?->only(['name', 'email', 'phone']),
            'confirmed_by' => $order->confirmer?->name,
        ])->all());
    }
}
