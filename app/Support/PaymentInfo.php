<?php

namespace App\Support;

/**
 * DATA TUJUAN PEMBAYARAN (rekening bank dan QRIS)
 *
 * Diambil dari .env lewat config/palugada.php, lalu ditampilkan di halaman
 * pesanan (OrderController@show). Selama toko belum mengisi datanya sendiri,
 * yang tampil adalah data CONTOH dengan peringatan agar tidak mengirim uang.
 */
class PaymentInfo
{
    /**
     * Data pembayaran untuk halaman pesanan.
     *
     * @return array{banks: list<array{name: string, account_number: string, account_name: string}>, qris_image: string|null, bank_is_example: bool, qris_is_example: bool}
     */
    public static function forBuyer(): array
    {
        $banks = self::configuredBanks();
        $qris = (string) config('palugada.payment.qris_image');

        return [
            'banks' => $banks !== [] ? $banks : [[
                'name' => 'Bank Contoh',
                'account_number' => '0000000000',
                'account_name' => 'Palugada (Contoh)',
            ]],
            'qris_image' => $qris !== '' ? asset($qris) : null,
            'bank_is_example' => $banks === [],
            'qris_is_example' => $qris === '',
        ];
    }

    /**
     * Rekening toko yang nama bank, nomor, dan nama pemiliknya terisi semua,
     * sesuai urutan di config (bank 1, 2, 3). Rekening yang tidak lengkap dilewati.
     *
     * @return list<array{name: string, account_number: string, account_name: string}>
     */
    private static function configuredBanks(): array
    {
        $banks = [];

        foreach ((array) config('palugada.payment.banks', []) as $bank) {
            $entry = [
                'name' => trim((string) ($bank['name'] ?? '')),
                'account_number' => trim((string) ($bank['account_number'] ?? '')),
                'account_name' => trim((string) ($bank['account_name'] ?? '')),
            ];

            if (! in_array('', $entry, true)) {
                $banks[] = $entry;
            }
        }

        return $banks;
    }
}
