<?php

namespace App\Enums;

/**
 * SIAPA YANG MEMBATALKAN PESANAN (kolom orders.cancelled_by)
 */
enum OrderCanceller: string
{
    /** Pembeli membatalkan sendiri dari halaman pesanan. */
    case Buyer = 'BUYER';

    /** Kasir atau pemilik membatalkan dari Meja Kasir. */
    case Staff = 'STAFF';

    /** Dibatalkan otomatis karena batas waktu bayar habis. */
    case System = 'SYSTEM';

    /**
     * Alasan pembatalan yang ditampilkan ke pembeli.
     */
    public function label(): string
    {
        return match ($this) {
            self::Buyer => 'Dibatalkan oleh pembeli',
            self::Staff => 'Dibatalkan oleh toko',
            self::System => 'Batas waktu pembayaran habis',
        };
    }
}
