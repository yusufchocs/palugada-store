const rupiah = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

const millions = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });

/**
 * Format a decimal string coming from the API as rupiah.
 */
export function formatRupiah(value: string | number): string {
    return rupiah.format(Number(value));
}

/**
 * The price range a unit advertises, for example "Rp 4.200.000 – Rp 4.600.000".
 * Equal ends collapse into a single price.
 */
export function formatPriceRange(
    min: string | number,
    max: string | number,
): string {
    return Number(min) === Number(max)
        ? formatRupiah(min)
        : `${formatRupiah(min)} – ${formatRupiah(max)}`;
}

/**
 * The same range short enough for a product card: "Rp 4,2 – 4,6 jt".
 */
export function formatShortPriceRange(
    min: string | number,
    max: string | number,
): string {
    if (Number(min) < 1_000_000) {
        return formatPriceRange(min, max);
    }

    const low = millions.format(Number(min) / 1_000_000);
    const high = millions.format(Number(max) / 1_000_000);

    return low === high ? `Rp ${low} jt` : `Rp ${low} – ${high} jt`;
}
