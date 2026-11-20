<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\UnitStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CompleteOrderRequest;
use App\Http\Requests\Admin\DestroyOrderRequest;
use App\Http\Requests\Admin\UpdateOrderTrackingRequest;
use App\Models\Admin;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    /**
     * List bookings with search and status filters.
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $statusStr = strtoupper(trim((string) $request->string('status')));
        $status = OrderStatus::tryFrom($statusStr) ?? (
            $statusStr === 'PAID_BOOKED' ? OrderStatus::Paid : (
                $statusStr === 'UNPAID' ? OrderStatus::Pending : null
            )
        );

        $orders = Order::query()
            ->with(['product:id,name,imei', 'user:id,name,email'])
            ->when($search !== '', fn (Builder $query) => $query->where(
                fn (Builder $query) => $query
                    ->whereLike('order_code', "%{$search}%", caseSensitive: false)
                    ->orWhereHas('product', fn (Builder $product) => $product
                        ->whereLike('name', "%{$search}%", caseSensitive: false)
                        ->orWhereLike('imei', "%{$search}%", caseSensitive: false))
                    ->orWhereHas('user', fn (Builder $user) => $user
                        ->whereLike('name', "%{$search}%", caseSensitive: false)
                        ->orWhereLike('email', "%{$search}%", caseSensitive: false))
            ))
            ->when($status instanceof OrderStatus, fn (Builder $query) => $query->where('payment_status', $status))
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString()
            ->through(function (Order $order): Order {
                $order->product?->makeVisible('imei');

                return $order;
            });

        return Inertia::render('admin/orders/index', [
            'orders' => $orders,
            'filters' => [
                'search' => $search,
                'status' => $status?->value,
            ],
            'statuses' => $this->statusOptions(),
        ]);
    }

    /**
     * Show a booking for verification or completion.
     */
    public function show(Order $order): Response
    {
        $order->load(['product.brand:id,name', 'user:id,name,email', 'verifiedByAdmin:id,name']);
        $order->product?->makeVisible(['imei', 'cost_price']);

        $payload = $order->toArray();
        $payload['verified_by_admin'] = $order->verifiedByAdmin !== null
            ? ['id' => $order->verifiedByAdmin->id, 'name' => $order->verifiedByAdmin->name]
            : null;

        return Inertia::render('admin/orders/show', [
            'order' => $payload,
            'statuses' => $this->statusOptions(),
        ]);
    }

    /**
     * Save the courier tracking number for a shipping order.
     */
    public function updateTracking(UpdateOrderTrackingRequest $request, Order $order): RedirectResponse
    {
        $order->update(['shipping_tracking_number' => $request->validated('shipping_tracking_number')]);

        return back()->with('status', "Nomor resi untuk {$order->order_code} disimpan.");
    }

    /**
     * Verify handover (pickup code) or receipt (tracking number already on
     * file) and complete the transaction, activating the 30 day warranty.
     */
    public function complete(CompleteOrderRequest $request, Order $order): RedirectResponse
    {
        $admin = Auth::guard('admin')->user();

        DB::transaction(function () use ($order, $admin): void {
            $order->update([
                'wa_confirmed' => true,
                'booking_verified_at' => now(),
                'warranty_valid_until' => now()->addDays($order->product->warranty_days)->toDateString(),
                'verified_by_admin' => $admin instanceof Admin ? $admin->id : null,
            ]);

            $order->product->update(['status' => UnitStatus::Sold]);
        });

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('status', "Transaksi {$order->order_code} selesai. Garansi {$order->product->warranty_days} hari aktif.");
    }

    /**
     * Delete an order, typically one placed while testing the store. A unit
     * this order was still holding goes back on sale; a unit already handed
     * over stays sold.
     */
    public function destroy(DestroyOrderRequest $request, Order $order): RedirectResponse
    {
        $unitReleased = DB::transaction(function () use ($order): bool {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $product = Product::query()->whereKey($locked->product_id)->lockForUpdate()->first();

            $stillHoldsUnit = $locked->payment_status->holdsUnit() && ! $locked->wa_confirmed;
            $release = $stillHoldsUnit && $product?->status === UnitStatus::Booking;

            $locked->delete();

            if ($release) {
                $product->update(['status' => UnitStatus::Available]);
            }

            return $release;
        });

        $message = "Pesanan {$order->order_code} dihapus.";

        if ($unitReleased) {
            $message .= ' Unitnya kembali tersedia di katalog.';
        }

        return redirect()->route('admin.orders.index')->with('status', $message);
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function statusOptions(): array
    {
        return array_map(
            fn (OrderStatus $status): array => ['value' => $status->value, 'label' => $status->label()],
            OrderStatus::cases(),
        );
    }
}
