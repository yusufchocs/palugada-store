<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'PENDING';
    case Paid = 'PAID';
    case Expired = 'EXPIRED';
    case Failed = 'FAILED';
    case Cancelled = 'CANCELLED';

    public const Unpaid = self::Pending;

    public const PaidBooked = self::Paid;

    public const Completed = self::Paid;

    /**
     * Determine whether the order still holds the physical unit.
     */
    public function holdsUnit(): bool
    {
        return in_array($this, [self::Pending, self::Paid], true);
    }

    /**
     * Determine whether the unit should be released back to the catalog.
     */
    public function releasesUnit(): bool
    {
        return in_array($this, [self::Cancelled, self::Expired, self::Failed], true);
    }

    /**
     * Human readable label for order tables and status badges.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Pembayaran',
            self::Paid => 'Sudah Dibayar',
            self::Expired => 'Kedaluwarsa',
            self::Failed => 'Gagal',
            self::Cancelled => 'Dibatalkan',
        };
    }
}
