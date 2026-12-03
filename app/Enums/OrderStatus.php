<?php

namespace App\Enums;

/**
 * STATUS PESANAN (kolom orders.status)
 *
 * Urutan normal: PendingPayment → PaymentReview → Paid → Completed.
 * Pesanan yang belum dibayar bisa berakhir di Cancelled.
 * Perubahan status hanya terjadi lewat method di app/Models/Order.php.
 */
enum OrderStatus: string
{
    /** Menunggu pembeli membayar dan mengunggah bukti. */
    case PendingPayment = 'PENDING_PAYMENT';

    /** Bukti sudah diunggah dan menunggu dicek kasir. */
    case PaymentReview = 'PAYMENT_REVIEW';

    /** Uang sudah diterima; unit menunggu diambil pembeli. */
    case Paid = 'PAID';

    /** Unit sudah diambil di toko. */
    case Completed = 'COMPLETED';

    /** Dibatalkan sebelum dibayar. */
    case Cancelled = 'CANCELLED';

    /**
     * Status yang membuat unit "terkunci" untuk pesanan ini (tidak bisa dibeli
     * orang lain dan tidak boleh diubah pemilik).
     *
     * @return list<self>
     */
    public static function holdingStock(): array
    {
        return [self::PendingPayment, self::PaymentReview, self::Paid];
    }

    /**
     * Status yang masih menunggu pembayaran. Dipakai untuk batas maksimal
     * 3 pesanan belum lunas per pembeli.
     *
     * @return list<self>
     */
    public static function unpaid(): array
    {
        return [self::PendingPayment, self::PaymentReview];
    }

    /**
     * Label yang ditampilkan ke pengguna.
     */
    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'Menunggu Pembayaran',
            self::PaymentReview => 'Menunggu Konfirmasi',
            self::Paid => 'Lunas, Siap Diambil',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }
}
