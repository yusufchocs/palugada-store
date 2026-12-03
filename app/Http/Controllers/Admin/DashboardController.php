<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UnitStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use Inertia\Inertia;
use Inertia\Response;

/**
 * DASHBOARD PEMILIK
 *
 * URL: GET /admin/dashboard
 *
 * Menampilkan jumlah unit per status (Ready, Booking, Terjual) dan daftar unit
 * yang sedang dibooking. Kalau unit dibooking oleh pesanan web, kode
 * pesanannya ikut ditampilkan, karena unit itu diurus lewat Meja Kasir.
 */
class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('admin/dashboard', [
            'stats' => [
                'available_units' => Product::available()->count(),
                'booked_units' => Product::query()->where('status', UnitStatus::Booking)->count(),
                'sold_units' => Product::query()->where('status', UnitStatus::Sold)->count(),
            ],
            'bookedUnits' => Product::query()
                ->where('status', UnitStatus::Booking)
                ->with('brand:id,name')
                ->oldest('updated_at')
                ->get()
                ->map(fn (Product $product): array => [
                    ...$product->makeVisible('imei')->toArray(),
                    'order_code' => Order::holding($product)?->code,
                ]),
        ]);
    }
}
