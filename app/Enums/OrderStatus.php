<?php

namespace App\Enums;

enum OrderStatus: string
{
    /** Waiting for the buyer to pay and upload a proof. */
    case PendingPayment = 'PENDING_PAYMENT';
    /** A proof is waiting for the cashier to check it. */
    case PaymentReview = 'PAYMENT_REVIEW';
    /** The money arrived; the buyer has yet to collect. */
    case Paid = 'PAID';
    /** Collected at the store. */
    case Completed = 'COMPLETED';
    case Cancelled = 'CANCELLED';

    /**
     * The states in which an order keeps its units off the shelf.
     *
     * @return list<self>
     */
    public static function holdingStock(): array
    {
        return [self::PendingPayment, self::PaymentReview, self::Paid];
    }

    /**
     * The states that still wait on a payment.
     *
     * @return list<self>
     */
    public static function unpaid(): array
    {
        return [self::PendingPayment, self::PaymentReview];
    }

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
