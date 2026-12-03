<?php

namespace App\Enums;

/**
 * CARA BAYAR (kolom orders.payment_method)
 */
enum PaymentMethod: string
{
    case Qris = 'QRIS';
    case Transfer = 'TRANSFER';

    /**
     * Label yang ditampilkan ke pengguna.
     */
    public function label(): string
    {
        return match ($this) {
            self::Qris => 'QRIS',
            self::Transfer => 'Transfer bank',
        };
    }
}
