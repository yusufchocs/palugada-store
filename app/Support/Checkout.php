<?php

namespace App\Support;

use App\Enums\OrderStatus;
use App\Enums\UnitStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Turns a buyer's cart into an order.
 */
class Checkout
{
    /**
     * Book every unit in the cart for the buyer, or none of them.
     *
     * @param  int  $expectedTotal  The total the buyer saw and agreed to.
     *
     * @throws ValidationException
     */
    public function place(User $buyer, int $expectedTotal): Order
    {
        return DB::transaction(function () use ($buyer, $expectedTotal): Order {
            // One checkout at a time per buyer: a double click cannot order twice.
            User::query()->lockForUpdate()->findOrFail($buyer->id);

            $limit = (int) config('palugada.orders.max_unpaid');
            $unpaid = Order::query()
                ->whereBelongsTo($buyer)
                ->whereIn('status', OrderStatus::unpaid())
                ->count();

            if ($unpaid >= $limit) {
                $this->refuse("Anda masih punya {$unpaid} pesanan yang belum dibayar. Bayar atau batalkan dulu.");
            }

            $ids = $buyer->cart()->pluck('products.id');

            if ($ids->isEmpty()) {
                $this->refuse('Keranjang Anda kosong.');
            }

            // Locked until the order is saved, so two buyers cannot both get
            // the same phone. The fixed order avoids deadlocks.
            $products = Product::query()->whereKey($ids)->orderBy('id')->lockForUpdate()->get();

            if ($products->contains(fn (Product $product): bool => ! $product->isBuyable())) {
                $this->refuse('Ada unit di keranjang yang sudah tidak bisa dibeli. Hapus dulu dari keranjang.');
            }

            $total = (int) $products->sum('price');

            if ($total !== $expectedTotal) {
                $this->refuse('Harga berubah sejak halaman dibuka. Periksa totalnya, lalu buat pesanan lagi.');
            }

            $order = Order::create([
                'code' => Order::newCode(),
                'user_id' => $buyer->id,
                'status' => OrderStatus::PendingPayment,
                'total' => $total,
                'payment_due_at' => now()->addHours((int) config('palugada.orders.payment_hours')),
            ]);

            $order->items()->createMany($products->map(fn (Product $product): array => [
                'product_id' => $product->id,
                'name' => $product->name,
                'variant' => $product->variant,
                'masked_imei' => $product->masked_imei,
                'price' => $product->price,
            ])->all());

            Product::query()->whereKey($ids)->update(['status' => UnitStatus::Booking]);

            $buyer->cart()->detach();

            return $order;
        });
    }

    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['cart' => $message]);
    }
}
