<?php

namespace App\Support;

/**
 * Where buyers send money. Until the store fills in its own details, example
 * ones are shown and clearly marked as such.
 */
class PaymentInfo
{
    /**
     * @return array{bank_name: string, account_number: string, account_name: string, qris_image: string|null, bank_is_example: bool, qris_is_example: bool}
     */
    public static function forBuyer(): array
    {
        $bank = (string) config('palugada.payment.bank_name');
        $number = (string) config('palugada.payment.account_number');
        $name = (string) config('palugada.payment.account_name');
        $qris = (string) config('palugada.payment.qris_image');
        $bankIsReal = $bank !== '' && $number !== '' && $name !== '';

        return [
            'bank_name' => $bankIsReal ? $bank : 'Bank Contoh',
            'account_number' => $bankIsReal ? $number : '0000000000',
            'account_name' => $bankIsReal ? $name : 'Palugada (Contoh)',
            'qris_image' => $qris !== '' ? asset($qris) : null,
            'bank_is_example' => ! $bankIsReal,
            'qris_is_example' => $qris === '',
        ];
    }
}
