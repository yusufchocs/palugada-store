<?php

namespace App\Enums;

/**
 * Who ended an order that was never paid.
 */
enum OrderCanceller: string
{
    case Buyer = 'BUYER';
    case Staff = 'STAFF';
    /** The payment deadline passed. */
    case System = 'SYSTEM';

    public function label(): string
    {
        return match ($this) {
            self::Buyer => 'Dibatalkan oleh pembeli',
            self::Staff => 'Dibatalkan oleh toko',
            self::System => 'Batas waktu pembayaran habis',
        };
    }
}
