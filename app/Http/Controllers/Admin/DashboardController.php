<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\UnitStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Show the admin dashboard summary.
     */
    public function __invoke(): Response
    {
        $completedTotals = DB::table('orders')
            ->join('products', 'products.id', '=', 'orders.product_id')
            ->where('orders.payment_status', OrderStatus::Paid->value)
            ->where('orders.wa_confirmed', true)
            ->selectRaw('coalesce(sum(orders.amount), 0) as revenue')
            ->selectRaw('coalesce(sum(orders.amount - products.cost_price), 0) as profit')
            ->first();

        return Inertia::render('admin/dashboard', [
            'stats' => [
                'available_units' => Product::available()->count(),
                'booked_units' => Product::where('status', UnitStatus::Booking)->count(),
                'awaiting_fulfillment' => Order::awaitingFulfillment()->count(),
                'total_revenue' => (string) ($completedTotals->revenue ?? 0),
                'gross_profit' => (string) ($completedTotals->profit ?? 0),
            ],
            'fulfillmentQueue' => Order::awaitingFulfillment()
                ->with(['product:id,name,imei', 'user:id,name'])
                ->oldest('booking_verified_at')
                ->take(10)
                ->get(['id', 'order_code', 'fulfillment_method', 'wa_confirmed', 'booking_verified_at', 'product_id', 'user_id']),
        ]);
    }
}
