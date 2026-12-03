import { button } from '@/components/button-styles';
import EmptyState from '@/components/empty-state';
import { fieldClass } from '@/components/form-field';
import Notice from '@/components/notice';
import AdminLayout from '@/layouts/admin-layout';
import { formatDate, formatDateTime, formatRupiah } from '@/lib/format';
import { index } from '@/routes/admin/reports';
import type { SalesReport } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState, type FormEvent, type ReactNode } from 'react';

type Period = { label: string; from: string; to: string };
type Filters = { from: string; to: string };

const cell = 'px-4 py-3 align-top';

function Table({
    headings,
    children,
}: {
    headings: string[];
    children: ReactNode;
}) {
    return (
        <div className="mt-3 overflow-x-auto rounded-[18px] border border-border print:overflow-visible">
            <table className="w-full text-left text-sm">
                <thead className="bg-canvas text-muted">
                    <tr>
                        {headings.map((heading) => (
                            <th
                                key={heading}
                                className={`${cell} font-semibold whitespace-nowrap`}
                            >
                                {heading}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody className="divide-y divide-border">{children}</tbody>
            </table>
        </div>
    );
}

function PeriodForm({
    filters,
    periods,
}: {
    filters: Filters;
    periods: Period[];
}) {
    const errors = usePage().props.errors;
    const [from, setFrom] = useState(filters.from);
    const [to, setTo] = useState(filters.to);

    function submit(event: FormEvent) {
        event.preventDefault();
        router.get(index.url(), { from, to }, { preserveScroll: true });
    }

    // On the first of a month "today" and "this month" are the same period, so
    // only the first shortcut that fits lights up.
    const activeLabel = periods.find(
        (period) => period.from === filters.from && period.to === filters.to,
    )?.label;

    return (
        <div className="rounded-[18px] bg-canvas p-4 print:hidden">
            <div className="flex flex-wrap gap-2">
                {periods.map((period) => {
                    const active = period.label === activeLabel;

                    return (
                        <Link
                            key={period.label}
                            href={index.url({
                                query: { from: period.from, to: period.to },
                            })}
                            aria-current={active ? 'true' : undefined}
                            className={`rounded-full border px-4 py-1.5 text-sm font-semibold ${
                                active
                                    ? 'border-primary bg-primary text-white'
                                    : 'border-border-input bg-white text-ink'
                            }`}
                        >
                            {period.label}
                        </Link>
                    );
                })}
            </div>

            <form
                onSubmit={submit}
                className="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end"
            >
                <label className="flex-1 text-sm font-semibold">
                    Dari tanggal
                    <input
                        type="date"
                        value={from}
                        onChange={(event) => setFrom(event.target.value)}
                        required
                        className={`${fieldClass} mt-1.5`}
                    />
                </label>
                <label className="flex-1 text-sm font-semibold">
                    Sampai tanggal
                    <input
                        type="date"
                        value={to}
                        onChange={(event) => setTo(event.target.value)}
                        required
                        className={`${fieldClass} mt-1.5`}
                    />
                </label>
                <button type="submit" className={button('primary', 'large')}>
                    Tampilkan
                </button>
            </form>

            {(errors?.from || errors?.to) && (
                <div className="mt-3 rounded-[12px] bg-white">
                    <Notice tone="error">{errors.from ?? errors.to}</Notice>
                </div>
            )}
        </div>
    );
}

export default function SalesReportPage({
    filters,
    periods,
    report,
}: {
    filters: Filters;
    periods: Period[];
    report: SalesReport;
}) {
    const cards = [
        {
            label: 'Total Pendapatan',
            value: formatRupiah(report.totals.revenue),
        },
        { label: 'Pesanan Lunas', value: report.totals.orders },
        { label: 'Unit Terjual', value: report.totals.units },
    ];

    return (
        <AdminLayout
            title="Laporan Penjualan"
            actions={
                <button
                    type="button"
                    onClick={() => window.print()}
                    className={`${button('secondary')} print:hidden`}
                >
                    Cetak / simpan PDF
                </button>
            }
        >
            <Head title="Laporan Penjualan" />

            {/* Keyed so a shortcut also updates the two date fields. */}
            <PeriodForm
                key={`${filters.from}_${filters.to}`}
                filters={filters}
                periods={periods}
            />

            <p className="mt-5 text-sm text-muted">
                Periode {formatDate(filters.from)} sampai{' '}
                {formatDate(filters.to)}. Hanya pesanan web yang pembayarannya
                sudah diterima. Unit yang ditandai terjual secara manual tidak
                dihitung.
            </p>

            <div className="mt-4 grid gap-4 sm:grid-cols-3 print:grid-cols-3">
                {cards.map((card) => (
                    <div
                        key={card.label}
                        className="rounded-[18px] border border-border p-5"
                    >
                        <p className="text-sm text-muted">{card.label}</p>
                        <p className="mt-1 text-2xl font-semibold">
                            {card.value}
                        </p>
                    </div>
                ))}
            </div>

            {report.sales.length === 0 ? (
                <div className="mt-6">
                    <EmptyState
                        icon="chart"
                        title="Belum ada penjualan pada periode ini."
                        description="Penjualan muncul setelah kasir menerima pembayaran."
                    />
                </div>
            ) : (
                <>
                    <section className="mt-8">
                        <h2 className="text-lg font-semibold">
                            Menurut Cara Bayar
                        </h2>
                        <Table
                            headings={[
                                'Cara bayar',
                                'Pesanan',
                                'Unit',
                                'Pendapatan',
                            ]}
                        >
                            {report.by_method.map((row) => (
                                <tr key={row.method}>
                                    <td className={cell}>{row.method}</td>
                                    <td className={cell}>{row.orders}</td>
                                    <td className={cell}>{row.units}</td>
                                    <td className={`${cell} whitespace-nowrap`}>
                                        {formatRupiah(row.revenue)}
                                    </td>
                                </tr>
                            ))}
                        </Table>
                    </section>

                    <section className="mt-8">
                        <h2 className="text-lg font-semibold">Per Hari</h2>
                        <Table
                            headings={[
                                'Tanggal',
                                'Pesanan',
                                'Unit',
                                'Pendapatan',
                            ]}
                        >
                            {report.by_day.map((row) => (
                                <tr key={row.date}>
                                    <td className={cell}>
                                        {formatDate(row.date)}
                                    </td>
                                    <td className={cell}>{row.orders}</td>
                                    <td className={cell}>{row.units}</td>
                                    <td className={`${cell} whitespace-nowrap`}>
                                        {formatRupiah(row.revenue)}
                                    </td>
                                </tr>
                            ))}
                        </Table>
                    </section>

                    <section className="mt-8">
                        <h2 className="text-lg font-semibold">
                            Rincian Penjualan
                        </h2>
                        <Table
                            headings={[
                                'Dibayar',
                                'Pesanan',
                                'Unit',
                                'Pembayaran',
                                'Total',
                            ]}
                        >
                            {report.sales.map((sale) => (
                                <tr key={sale.code}>
                                    <td className={cell}>
                                        {sale.paid_at
                                            ? formatDateTime(sale.paid_at)
                                            : '-'}
                                    </td>
                                    <td className={cell}>
                                        <span className="block font-semibold whitespace-nowrap">
                                            {sale.code}
                                        </span>
                                        <span className="block text-muted">
                                            {sale.buyer}
                                        </span>
                                        <span className="block text-xs text-muted">
                                            {sale.status_label}
                                        </span>
                                    </td>
                                    <td className={cell}>
                                        {sale.items.map((item, position) => (
                                            <span
                                                key={`${position}-${item}`}
                                                className="block"
                                            >
                                                {item}
                                            </span>
                                        ))}
                                    </td>
                                    <td className={cell}>
                                        <span className="block">
                                            {sale.method}
                                        </span>
                                        <span className="block text-xs text-muted">
                                            Diterima {sale.confirmed_by ?? '-'}
                                        </span>
                                    </td>
                                    <td
                                        className={`${cell} font-semibold whitespace-nowrap`}
                                    >
                                        {formatRupiah(sale.total)}
                                    </td>
                                </tr>
                            ))}
                        </Table>
                    </section>
                </>
            )}
        </AdminLayout>
    );
}
