<?php

namespace App\Support;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Money received through web orders between two dates. A sale counts on the
 * day its payment was accepted, by the store's own clock.
 */
class SalesReport
{
    public static function timezone(): string
    {
        return (string) config('palugada.store.timezone');
    }

    /**
     * @param  string  $from  First day, as Y-m-d in the store's time zone.
     * @param  string  $to  Last day, included.
     * @return array<string, mixed>
     */
    public static function between(string $from, string $to): array
    {
        $start = CarbonImmutable::createFromFormat('!Y-m-d', $from, self::timezone());
        $end = CarbonImmutable::createFromFormat('!Y-m-d', $to, self::timezone());

        $orders = Order::query()
            ->whereIn('status', [OrderStatus::Paid, OrderStatus::Completed])
            // Times are stored in the application's zone, not the store's.
            ->where('paid_at', '>=', $start?->setTimezone((string) config('app.timezone')))
            ->where('paid_at', '<', $end?->addDay()->setTimezone((string) config('app.timezone')))
            ->with(['items', 'user:id,name', 'confirmer:id,name'])
            ->latest('paid_at')
            ->latest('id')
            ->get();

        return [
            'totals' => self::totals($orders),
            'by_method' => array_map(fn (PaymentMethod $method): array => [
                'method' => $method->label(),
                ...self::totals($orders->where('payment_method', $method)),
            ], PaymentMethod::cases()),
            // Newest day first, like the list of sales.
            'by_day' => $orders
                ->groupBy(fn (Order $order): string => self::localDay($order))
                ->map(fn (Collection $day, string $date): array => ['date' => $date, ...self::totals($day)])
                ->values()
                ->all(),
            'sales' => $orders->map(fn (Order $order): array => [
                'code' => $order->code,
                'paid_at' => $order->paid_at?->toIso8601String(),
                'status_label' => $order->status->label(),
                'buyer' => $order->user?->name,
                'method' => $order->payment_method?->label(),
                'confirmed_by' => $order->confirmer?->name,
                'items' => $order->items
                    ->map(fn (OrderItem $item): string => "{$item->name} ({$item->variant})")
                    ->all(),
                'total' => $order->total,
            ])->values()->all(),
        ];
    }

    /**
     * @param  Collection<int, Order>  $orders
     * @return array{orders: int, units: int, revenue: int}
     */
    private static function totals(Collection $orders): array
    {
        return [
            'orders' => $orders->count(),
            'units' => (int) $orders->sum(fn (Order $order): int => $order->items->count()),
            'revenue' => (int) $orders->sum('total'),
        ];
    }

    private static function localDay(Order $order): string
    {
        return (string) $order->paid_at?->copy()->setTimezone(self::timezone())->format('Y-m-d');
    }
}
