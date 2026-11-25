<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UnitStatus;
use App\Http\Controllers\Controller;
use App\Models\Product;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Show stock counts and the units currently booked for a buyer.
     */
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
                ->map(fn (Product $product): Product => $product->makeVisible('imei')),
        ]);
    }
}
