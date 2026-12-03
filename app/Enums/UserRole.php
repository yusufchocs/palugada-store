<?php

namespace App\Enums;

use Illuminate\Support\Str;

/**
 * PERAN AKUN (kolom users.role)
 *
 *  BUYER   : pembeli, mendaftar sendiri
 *  CASHIER : kasir, dibuat oleh pemilik
 *  OWNER   : pemilik toko
 */
enum UserRole: string
{
    case Buyer = 'BUYER';
    case Cashier = 'CASHIER';
    case Owner = 'OWNER';

    /**
     * Nama route halaman utama tiap peran, tujuan setelah login.
     */
    public function homeRoute(): string
    {
        return match ($this) {
            self::Buyer => 'account',
            self::Cashier => 'cashier.dashboard',
            self::Owner => 'admin.dashboard',
        };
    }

    /**
     * Apakah peran ini boleh membuka alamat tertentu?
     *
     * Dipakai setelah login, supaya user tidak diarahkan ke halaman yang
     * nantinya menolak dia (misalnya kasir diarahkan ke /keranjang).
     * Penjagaan yang sebenarnya tetap dilakukan middleware "role" di routes.
     *
     * Aturan (diperiksa dari atas ke bawah):
     *  pesanan/{kode}/bukti                 → semua peran (dicek lagi di controller)
     *  admin/...                            → hanya pemilik
     *  kasir/...                            → kasir dan pemilik
     *  akun, keranjang, checkout, pesanan   → hanya pembeli
     *  selain itu                           → semua peran
     */
    public function mayOpen(string $path): bool
    {
        $path = trim($path, '/');

        return match (true) {
            Str::is('pesanan/*/bukti', $path) => true,
            Str::is(['admin', 'admin/*'], $path) => $this === self::Owner,
            Str::is(['kasir', 'kasir/*'], $path) => $this !== self::Buyer,
            Str::is(['akun', 'akun/*', 'keranjang', 'keranjang/*', 'checkout', 'pesanan/*'], $path) => $this === self::Buyer,
            default => true,
        };
    }
}
