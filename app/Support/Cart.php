<?php

namespace App\Support;

use App\Models\Product;
use App\Models\User;

/**
 * KERANJANG BELANJA PEMBELI
 *
 * Keranjang disimpan di tabel `cart_items` (penghubung users ↔ products).
 * Memasukkan unit ke keranjang TIDAK mengunci unit itu; penguncian baru
 * terjadi saat checkout (lihat App\Support\Checkout).
 *
 * Kelas ini dipakai oleh dua halaman:
 *  - halaman keranjang  (CartController@index)
 *  - halaman checkout   (CheckoutController@create)
 */
class Cart
{
    /**
     * Ringkasan isi keranjang untuk ditampilkan.
     *
     * Alur:
     *  1. Ambil semua unit di keranjang, urut dari yang paling dulu dimasukkan.
     *  2. Ubah setiap unit menjadi data sederhana untuk halaman React.
     *  3. Total hanya menjumlahkan unit yang MASIH bisa dibeli.
     *  4. "ready" bernilai true kalau keranjang tidak kosong dan semua unitnya
     *     masih bisa dibeli. Checkout hanya boleh dibuka kalau ready = true.
     *
     * @return array{items: list<array{id: int, name: string, slug: string, variant: string, price: int|null, image: string|null, buyable: bool}>, total: int, ready: bool}
     */
    public static function summary(User $buyer): array
    {
        $products = $buyer->cart()
            ->orderByPivot('created_at')
            ->orderBy('products.id')
            ->get();

        $items = $products->map(fn (Product $product): array => [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'variant' => $product->variant,
            'price' => $product->price,
            'image' => $product->image_urls[0] ?? null,
            'buyable' => $product->isBuyable(),
        ]);

        $buyableProducts = $products->filter(fn (Product $product): bool => $product->isBuyable());

        return [
            'items' => array_values($items->all()),
            'total' => (int) $buyableProducts->sum('price'),
            'ready' => $products->isNotEmpty() && $buyableProducts->count() === $products->count(),
        ];
    }
}
