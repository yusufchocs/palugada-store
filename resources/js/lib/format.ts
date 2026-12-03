const wholeNumber = new Intl.NumberFormat('id-ID');

/** Whole rupiah, for example "Rp 5.250.000". */
export function formatRupiah(amount: number): string {
    return `Rp ${wholeNumber.format(amount)}`;
}

/** What a price field shows while its digits are being typed: "5.250.000". */
export function groupDigits(digits: string): string {
    return digits === '' ? '' : wholeNumber.format(Number(digits));
}

const dateTime = new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    timeZoneName: 'short',
});

/** A moment in the reader's own time zone. */
export function formatDateTime(iso: string): string {
    return dateTime.format(new Date(iso));
}

const calendarDay = new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
});

/** A calendar day such as "2026-12-01", the same wherever it is read. */
export function formatDate(day: string): string {
    const [year, month, date] = day.split('-').map(Number);

    return calendarDay.format(new Date(year, month - 1, date));
}
