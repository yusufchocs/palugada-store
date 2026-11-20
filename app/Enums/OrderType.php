<?php

namespace App\Enums;

enum OrderType: string
{
    case StorePickup = 'STORE_PICKUP';
    case Delivery = 'DELIVERY';

    public const Shipping = self::Delivery;

    /**
     * Determine whether this fulfillment method needs a recipient address.
     */
    public function requiresShippingAddress(): bool
    {
        return $this === self::Delivery;
    }

    /**
     * Human readable label used on checkout and the WhatsApp message.
     */
    public function label(): string
    {
        return match ($this) {
            self::StorePickup => 'Ambil di Toko',
            self::Delivery => 'Kirim Ekspedisi',
        };
    }
}
