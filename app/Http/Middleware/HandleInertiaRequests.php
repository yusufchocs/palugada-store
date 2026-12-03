<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Illuminate\Http\Request;
use Inertia\Middleware;

/**
 * PENGHUBUNG LARAVEL ↔ REACT (Inertia)
 *
 * Berjalan di SETIAP halaman. Data di method share() otomatis tersedia di
 * semua halaman React lewat usePage().props, tanpa perlu dikirim satu per
 * satu dari setiap controller.
 */
class HandleInertiaRequests extends Middleware
{
    /**
     * File Blade pembungkus yang dimuat saat halaman pertama kali dibuka
     * (resources/views/app.blade.php).
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Versi aset (JS/CSS). Kalau berubah setelah build ulang, browser memuat
     * ulang halaman penuh supaya memakai aset terbaru.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Data yang dikirim ke semua halaman React.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            // Data toko: nama, nomor WhatsApp, alamat, jam buka (config/palugada.php).
            'store' => config('palugada.store'),
            'auth' => [
                // Hanya kolom yang dibutuhkan tampilan. Password tidak pernah dikirim.
                'user' => $request->user()?->only(['id', 'name', 'email', 'role']),
            ],
            // Jumlah isi keranjang untuk ikon di navbar. Hanya pembeli yang punya keranjang.
            'cartCount' => fn (): int => $request->user()?->role === UserRole::Buyer
                ? $request->user()->cart()->count()
                : 0,
            // Pesan singkat setelah sebuah aksi (misalnya "Pesanan dibatalkan."),
            // ditampilkan sebagai toast oleh flash-toast.tsx.
            'flash' => [
                'status' => $request->session()->get('status'),
            ],
        ];
    }
}
