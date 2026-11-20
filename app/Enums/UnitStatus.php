<?php

namespace App\Enums;

enum UnitStatus: string
{
    case Available = 'AVAILABLE';
    case Booking = 'BOOKING';
    case Sold = 'SOLD';

    public const PendingPayment = self::Booking;

    public const Booked = self::Booking;

    public const Archived = self::Sold;

    /**
     * Determine whether the unit may still be added to a cart or checked out.
     */
    public function isPurchasable(): bool
    {
        return $this === self::Available;
    }

    /**
     * Determine whether the unit is locked out of the public catalog.
     */
    public function isLocked(): bool
    {
        return in_array($this, [self::Booking, self::Sold], true);
    }

    /**
     * Human readable label for the admin catalog and storefront badges.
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
