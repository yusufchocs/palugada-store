<?php

namespace App\Http\Controllers\Cashier;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * The cashier's desk, with what needs action first: proofs to check, paid
     * orders to hand over, orders still unpaid, then the latest finished ones.
     */
    public function __invoke(): Response
    {
        return Inertia::render('cashier/dashboard', [
            // Whoever has waited longest comes first.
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
     * The cashier also needs to know who to chat with.
     *
     * @param  Builder<Order>  $query
     * @return list<array<string, mixed>>
     */
    private function orders(Builder $query): array
    {
        return array_values($query->with(['items', 'user:id,name,email,phone', 'confirmer:id,name'])->get()
            ->map(fn (Order $order): array => [
                ...$order->summary(),
                'buyer' => $order->user?->only(['name', 'email', 'phone']),
                'confirmed_by' => $order->confirmer?->name,
            ])->all());
    }
}
