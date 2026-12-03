<?php

namespace App\Support;

use App\Enums\OrderStatus;
use App\Enums\UnitStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * CHECKOUT: MENGUBAH ISI KERANJANG MENJADI PESANAN
 *
 * Dipanggil dari CheckoutController@store saat pembeli menekan "Buat Pesanan".
 *
 * Semua langkah dijalankan di dalam SATU transaksi database. Kalau satu
 * langkah gagal, semua perubahan dibatalkan: tidak ada pesanan setengah jadi.
 */
class Checkout
{
    /**
     * Buat pesanan untuk semua unit di keranjang pembeli (semua atau tidak sama sekali).
     *
     * Alur:
     *  1. Kunci akun pembeli         → klik dua kali tidak membuat dua pesanan.
     *  2. Cek batas pesanan          → maksimal 3 pesanan belum lunas per pembeli.
     *  3. Kunci unit di keranjang    → dua pembeli tidak bisa membeli HP yang sama.
     *  4. Cek unit masih bisa dibeli.
     *  5. Cek total harga sama dengan yang dilihat pembeli.
     *  6. Simpan pesanan dan salinan unitnya (order_items).
     *  7. Ubah status unit menjadi BOOKING dan kosongkan keranjang.
     *
     * @param  int  $expectedTotal  Total yang dilihat dan disetujui pembeli di halaman checkout.
     *
     * @throws ValidationException Kalau salah satu pengecekan gagal.
     */
    public function place(User $buyer, int $expectedTotal): Order
    {
        return DB::transaction(function () use ($buyer, $expectedTotal): Order {
            // Langkah 1
            User::query()->lockForUpdate()->findOrFail($buyer->id);

            // Langkah 2
            $this->ensureUnpaidLimitNotReached($buyer);

            // Langkah 3
            $products = $this->lockCartProducts($buyer);

            // Langkah 4
            if ($products->contains(fn (Product $product): bool => ! $product->isBuyable())) {
                $this->refuse('Ada unit di keranjang yang sudah tidak bisa dibeli. Hapus dulu dari keranjang.');
            }

            // Langkah 5
            $total = (int) $products->sum('price');

            if ($total !== $expectedTotal) {
                $this->refuse('Harga berubah sejak halaman dibuka. Periksa totalnya, lalu buat pesanan lagi.');
            }

            // Langkah 6
            $order = $this->createOrder($buyer, $products, $total);

            // Langkah 7
            Product::query()->whereKey($products->modelKeys())->update(['status' => UnitStatus::Booking]);
            $buyer->cart()->detach();

            return $order;
        });
    }

    /**
     * Tolak kalau pembeli sudah punya terlalu banyak pesanan yang belum lunas,
     * supaya satu orang tidak bisa memborong (membooking) seluruh stok.
     */
    private function ensureUnpaidLimitNotReached(User $buyer): void
    {
        $limit = (int) config('palugada.orders.max_unpaid');

        $unpaid = Order::query()
            ->whereBelongsTo($buyer)
            ->whereIn('status', OrderStatus::unpaid())
            ->count();

        if ($unpaid >= $limit) {
            $this->refuse("Anda masih punya {$unpaid} pesanan yang belum dibayar. Bayar atau batalkan dulu.");
        }
    }

    /**
     * Ambil unit-unit di keranjang sambil MENGUNCI barisnya sampai transaksi
     * selesai. Pembeli lain yang checkout unit yang sama harus menunggu.
     * Diurutkan berdasarkan id agar dua checkout tidak saling menunggu (deadlock).
     *
     * @return Collection<int, Product>
     */
    private function lockCartProducts(User $buyer): Collection
    {
        $ids = $buyer->cart()->pluck('products.id');

        if ($ids->isEmpty()) {
            $this->refuse('Keranjang Anda kosong.');
        }

        return Product::query()->whereKey($ids)->orderBy('id')->lockForUpdate()->get();
    }

    /**
     * Simpan pesanan baru beserta salinan setiap unit.
     *
     * Nama, varian, dan harga disalin ke order_items, sehingga riwayat pesanan
     * tidak ikut berubah kalau produknya nanti diubah atau dihapus.
     *
     * @param  Collection<int, Product>  $products
     */
    private function createOrder(User $buyer, Collection $products, int $total): Order
    {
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

        return $order;
    }

    /**
     * Hentikan checkout dan tampilkan pesan di halaman keranjang.
     */
    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['cart' => $message]);
    }
}
