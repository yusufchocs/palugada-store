<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Qris = 'QRIS';
    case Transfer = 'TRANSFER';

    public function label(): string
    {
        return match ($this) {
            self::Qris => 'QRIS',
            self::Transfer => 'Transfer bank',
        };
    }
}
