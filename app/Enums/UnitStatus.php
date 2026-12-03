<?php

namespace App\Enums;

/**
 * STATUS UNIT HP (kolom products.status)
 *
 *  AVAILABLE : Ready, bisa dibeli
 *  BOOKING   : Tidak Ready, sedang dipesan (lewat web atau oleh pemilik)
 *  SOLD      : terjual, tidak tampil di katalog
 */
enum UnitStatus: string
{
    case Available = 'AVAILABLE';
    case Booking = 'BOOKING';
    case Sold = 'SOLD';

    /**
     * Apakah unit masih tampil di katalog? Semua status kecuali Sold.
     */
    public function isListed(): bool
    {
        return $this !== self::Sold;
    }

    /**
     * Label untuk pilihan status di halaman pemilik.
     * (Halaman toko menampilkan "Ready" / "Tidak Ready" dari kodenya sendiri.)
     */
    public function label(): string
    {
        return match ($this) {
            self::Available => 'Tersedia',
            self::Booking => 'Booking',
            self::Sold => 'Terjual',
        };
    }
}
