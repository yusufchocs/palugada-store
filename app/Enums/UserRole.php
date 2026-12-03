<?php

namespace App\Enums;

use Illuminate\Support\Str;

/**
 * The three kinds of account. A buyer registers on their own; cashiers are
 * created by the owner.
 */
enum UserRole: string
{
    case Buyer = 'BUYER';
    case Cashier = 'CASHIER';
    case Owner = 'OWNER';

    /**
     * The page this role lands on after signing in.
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
     * Whether a page on this site is open to the role. Used to avoid sending
     * someone, after signing in, to a page that would only refuse them.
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
