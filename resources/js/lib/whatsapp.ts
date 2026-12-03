import { formatRupiah } from '@/lib/format';
import type { Product } from '@/types';

/**
 * A chat with the store, optionally with the first message already typed.
 */
export function whatsappUrl(number: string, message?: string): string {
    const base = `https://wa.me/${number}`;

    return message ? `${base}?text=${encodeURIComponent(message)}` : base;
}

/**
 * The opening message of a buyer asking about one unit. The IMEI stays masked,
 * as it is on the storefront.
 */
export function unitEnquiry(product: Product, link: string): string {
    return [
        'Halo Palugada, saya mau tanya soal unit ini.',
        '',
        `Unit: ${product.name} ${product.variant}`,
        ...(product.price === null
            ? []
            : [`Harga: ${formatRupiah(product.price)}`]),
        `IMEI: ${product.masked_imei}`,
        `Tautan: ${link}`,
        '',
        'Terima kasih.',
    ].join('\n');
}

/** wa.me wants the country code in place of the leading zero. */
export function internationalNumber(phone: string): string {
    return phone.replace(/\D/g, '').replace(/^0/, '62');
}

/**
 * A buyer's message to the cashier about an order. With a method, it asks for
 * the proof just sent to be checked.
 */
export function orderMessage(
    code: string,
    total: number,
    paidBy: string | null = null,
): string {
    return [
        paidBy
            ? 'Halo Kasir Palugada, saya sudah membayar dan mengunggah buktinya. Mohon dikonfirmasi.'
            : 'Halo Kasir Palugada, saya mau membayar pesanan ini.',
        '',
        `Kode pesanan: ${code}`,
        `Total: ${formatRupiah(total)}`,
        ...(paidBy ? [`Cara bayar: ${paidBy}`] : []),
        '',
        'Terima kasih.',
    ].join('\n');
}
