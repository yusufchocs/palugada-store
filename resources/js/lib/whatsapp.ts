import { formatPriceRange } from '@/lib/format';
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
        'Halo PaluGada, saya mau tanya harga unit ini.',
        '',
        `Unit: ${product.model_name} ${product.variant}`,
        `IMEI: ${product.masked_imei}`,
        `Kisaran harga: ${formatPriceRange(product.price_min, product.price_max)}`,
        `Tautan: ${link}`,
        '',
        'Terima kasih.',
    ].join('\n');
}
