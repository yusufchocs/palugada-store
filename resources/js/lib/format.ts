const rupiah = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

/**
 * Format a decimal string coming from the API as rupiah.
 */
export function formatRupiah(value: string | number): string {
    return rupiah.format(Number(value));
}
