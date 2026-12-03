<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\User;
use App\Support\Cart;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * KERANJANG (khusus pembeli)
 *
 * URL:
 *  GET    /keranjang            → index   : lihat isi keranjang
 *  POST   /keranjang/{id}       → store   : masukkan unit ke keranjang
 *  DELETE /keranjang/{id}       → destroy : keluarkan unit dari keranjang
 *
 * Memasukkan ke keranjang belum mengunci unit. Unit baru dikunci saat
 * pembeli menekan "Buat Pesanan" di halaman checkout.
 */
class CartController extends Controller
{
    /**
     * Tampilkan halaman keranjang.
     */
    public function index(Request $request): Response
    {
        return Inertia::render('cart/index', Cart::summary($this->buyer($request)));
    }

    /**
     * Masukkan satu unit ke keranjang.
     *
     * Ditolak kalau unit sudah tidak bisa dibeli (sudah dibooking, terjual,
     * disembunyikan, atau belum punya harga).
     */
    public function store(Request $request, Product $product): RedirectResponse
    {
        if (! $product->isBuyable()) {
            return back()->with('status', "{$product->name} sedang tidak bisa dibeli.");
        }

        // syncWithoutDetaching: tambahkan kalau belum ada, tanpa menggandakan.
        $this->buyer($request)->cart()->syncWithoutDetaching([$product->id]);

        return back()->with('status', "{$product->name} masuk keranjang.");
    }

    /**
     * Keluarkan satu unit dari keranjang.
     *
     * Parameter berupa angka id (bukan model Product), supaya unit yang sudah
     * dihapus pemilik tetap bisa dikeluarkan dari keranjang.
     */
    public function destroy(Request $request, int $product): RedirectResponse
    {
        $this->buyer($request)->cart()->detach($product);

        return back()->with('status', 'Unit dihapus dari keranjang.');
    }

    /**
     * Akun pembeli yang sedang login. Route ini dijaga middleware
     * "role:BUYER", jadi user pasti ada.
     */
    private function buyer(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
