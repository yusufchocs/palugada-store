<?php

namespace App\Enums;

enum UnitStatus: string
{
    case Available = 'AVAILABLE';
    case Booking = 'BOOKING';
    case Sold = 'SOLD';

    /**
     * Determine whether the storefront still shows the unit.
     */
    public function isListed(): bool
    {
        return $this !== self::Sold;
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
