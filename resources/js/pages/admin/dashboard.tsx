import { show as showOrder } from '@/actions/App/Http/Controllers/Admin/OrderController';
import AdminLayout from '@/layouts/admin-layout';
import { formatRupiah } from '@/lib/format';
import type { FulfillmentQueueItem } from '@/types';
import { Head, Link } from '@inertiajs/react';

type DashboardStats = {
    available_units: number;
    booked_units: number;
    awaiting_fulfillment: number;
    total_revenue: string;
    gross_profit: string;
};

const orderTypeLabels: Record<string, string> = {
    STORE_PICKUP: 'Ambil di Toko',
    DELIVERY: 'Kirim Ekspedisi',
};

const statCards: Array<{
    key: keyof DashboardStats;
    label: string;
    format?: (value: string | number) => string;
}> = [
    { key: 'total_revenue', label: 'Total Omzet', format: formatRupiah },
    { key: 'gross_profit', label: 'Laba Kotor', format: formatRupiah },
    { key: 'available_units', label: 'Unit Tersedia' },
    { key: 'booked_units', label: 'Unit Ter-booking' },
    { key: 'awaiting_fulfillment', label: 'Menunggu Serah Terima' },
];

export default function AdminDashboard({
    stats,
    fulfillmentQueue,
}: {
    stats: DashboardStats;
    fulfillmentQueue: FulfillmentQueueItem[];
}) {
    return (
        <AdminLayout title="Dashboard Admin">
            <Head title="Dashboard Admin" />

            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                {statCards.map(({ key, label, format }) => (
                    <div
                        key={key}
                        className="rounded-[24px] border border-border bg-white p-5"
                    >
                        <p className="text-sm text-muted">{label}</p>
                        <p className="mt-2 text-2xl font-medium">
                            {format ? format(stats[key]) : stats[key]}
                        </p>
                    </div>
                ))}
            </div>

            <section className="mt-8">
                <h2 className="text-sm font-medium">Antrean Booking Aktif</h2>
                <p className="mt-1 text-xs text-muted">
                    Pesanan yang sudah dibayar dan menunggu serah terima atau
                    konfirmasi WhatsApp.
                </p>

                {fulfillmentQueue.length === 0 ? (
                    <p className="mt-4 rounded-lg border border-dashed border-border p-6 text-center text-sm text-muted">
                        Tidak ada antrean saat ini.
                    </p>
                ) : (
                    <div className="mt-4 overflow-x-auto rounded-[24px] border border-border bg-white">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-border text-muted">
                                <tr>
                                    <th className="px-4 py-3 font-medium">
                                        No. Pesanan
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Unit
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Pembeli
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Metode
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        WhatsApp
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Aksi
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {fulfillmentQueue.map((order) => (
                                    <tr
                                        key={order.id}
                                        className="border-b border-border last:border-0"
                                    >
                                        <td className="px-4 py-3 font-mono text-xs">
                                            {order.order_number}
                                        </td>
                                        <td className="px-4 py-3">
                                            {order.product.model_name}
                                        </td>
                                        <td className="px-4 py-3">
                                            {order.user.name}
                                        </td>
                                        <td className="px-4 py-3">
                                            {orderTypeLabels[
                                                order.order_type
                                            ] ?? order.order_type}
                                        </td>
                                        <td className="px-4 py-3">
                                            {order.wa_confirmed
                                                ? 'Sudah'
                                                : 'Belum'}
                                        </td>
                                        <td className="px-4 py-3">
                                            <Link
                                                href={showOrder.url(order.id)}
                                                className="text-sm font-semibold text-primary hover:text-primary-hover"
                                            >
                                                Proses
                                            </Link>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </section>
        </AdminLayout>
    );
}
