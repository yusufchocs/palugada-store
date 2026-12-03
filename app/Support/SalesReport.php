<?php

namespace App\Support;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * PERHITUNGAN LAPORAN PENJUALAN
 *
 * Yang dihitung: pesanan web yang sudah LUNAS (PAID) atau SELESAI (COMPLETED).
 * Penjualan dicatat pada hari pembayarannya DITERIMA kasir (kolom paid_at),
 * menurut jam toko (STORE_TIMEZONE, bawaannya WITA).
 *
 * Dipakai oleh Admin\SalesReportController.
 */
class SalesReport
{
    /**
     * Zona waktu toko, misalnya "Asia/Makassar".
     */
    public static function timezone(): string
    {
        return (string) config('palugada.store.timezone');
    }

    /**
     * Laporan untuk rentang tanggal (keduanya ikut dihitung).
     *
     * Hasilnya:
     *  - totals    : jumlah pesanan, jumlah unit, dan total uang masuk
     *  - by_method : rincian per cara bayar (QRIS, Transfer)
     *  - by_day    : rincian per hari, terbaru di atas
     *  - sales     : daftar setiap penjualan
     *
     * @param  string  $from  Hari pertama, format Y-m-d menurut zona waktu toko.
     * @param  string  $to  Hari terakhir, ikut dihitung.
     * @return array<string, mixed>
     */
    public static function between(string $from, string $to): array
    {
        $orders = self::paidOrdersBetween($from, $to);

        return [
            'totals' => self::totals($orders),
            'by_method' => array_map(fn (PaymentMethod $method): array => [
                'method' => $method->label(),
                ...self::totals($orders->where('payment_method', $method)),
            ], PaymentMethod::cases()),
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
     * Ambil pesanan lunas/selesai yang pembayarannya diterima dalam rentang tanggal.
     *
     * Tanggal dari formulir memakai jam toko, sedangkan waktu di database
     * memakai jam aplikasi. Karena itu batasnya dikonversi dulu sebelum dicari.
     * Batas akhir memakai "sebelum hari berikutnya", supaya seluruh hari terakhir ikut.
     *
     * @return Collection<int, Order>
     */
    private static function paidOrdersBetween(string $from, string $to): Collection
    {
        $appTimezone = (string) config('app.timezone');
        $start = CarbonImmutable::createFromFormat('!Y-m-d', $from, self::timezone());
        $end = CarbonImmutable::createFromFormat('!Y-m-d', $to, self::timezone());

        return Order::query()
            ->whereIn('status', [OrderStatus::Paid, OrderStatus::Completed])
            ->where('paid_at', '>=', $start?->setTimezone($appTimezone))
            ->where('paid_at', '<', $end?->addDay()->setTimezone($appTimezone))
            ->with(['items', 'user:id,name', 'confirmer:id,name'])
            ->latest('paid_at')
            ->latest('id')
            ->get();
    }

    /**
     * Jumlah pesanan, jumlah unit, dan total uang dari sekumpulan pesanan.
     *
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

    /**
     * Tanggal pembayaran diterima, menurut jam toko (format Y-m-d).
     */
    private static function localDay(Order $order): string
    {
        return (string) $order->paid_at?->copy()->setTimezone(self::timezone())->format('Y-m-d');
    }
}
