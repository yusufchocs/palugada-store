import {
    index,
    show,
} from '@/actions/App/Http/Controllers/Admin/OrderController';
import DeleteOrderDialog from '@/components/delete-order-dialog';
import AdminLayout from '@/layouts/admin-layout';
import { formatRupiah } from '@/lib/format';
import type { AdminOrder, Paginated, SelectOption } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

type Filters = {
    search: string;
    status: string | null;
};

const orderTypeLabels: Record<string, string> = {
    STORE_PICKUP: 'Ambil di Toko',
    DELIVERY: 'Kirim Ekspedisi',
};

export default function OrderIndex({
    orders,
    filters,
    statuses,
}: {
    orders: Paginated<AdminOrder>;
    filters: Filters;
    statuses: SelectOption[];
}) {
    const [search, setSearch] = useState(filters.search);

    function applyFilters(next: Partial<Filters>) {
        router.get(
            index.url(),
            {
                search: next.search ?? search,
                status: next.status ?? filters.status ?? '',
            },
            { preserveState: true, replace: true },
        );
    }

    return (
        <AdminLayout title="Manajemen Pesanan">
            <Head title="Manajemen Pesanan" />

            <div className="mb-4 flex flex-wrap gap-3">
                <form
                    onSubmit={(event) => {
                        event.preventDefault();
                        applyFilters({ search });
                    }}
                    className="flex gap-2"
                >
                    <input
                        type="search"
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        placeholder="Cari no. pesanan, kode booking, unit, atau pembeli"
                        aria-label="Cari pesanan"
                        className="w-80 rounded-[12px] border border-border-input bg-white px-3 py-2.5 text-sm text-ink outline-none focus:border-primary"
                    />
                    <button
                        type="submit"
                        className="rounded-full border border-border-input px-3 py-2 text-sm font-semibold text-ink transition hover:bg-canvas"
                    >
                        Cari
                    </button>
                </form>

                <select
                    value={filters.status ?? ''}
                    aria-label="Filter status pesanan"
                    onChange={(event) =>
                        applyFilters({ status: event.target.value })
                    }
                    className="rounded-[12px] border border-border-input bg-white px-3 py-2.5 text-sm text-ink outline-none focus:border-primary"
                >
                    <option value="">Semua status</option>
                    {statuses.map((status) => (
                        <option key={status.value} value={status.value}>
                            {status.label}
                        </option>
                    ))}
                </select>
            </div>

            {orders.data.length === 0 ? (
                <p className="rounded-lg border border-dashed border-border p-8 text-center text-sm text-muted">
                    Belum ada pesanan yang cocok dengan filter ini.
                </p>
            ) : (
                <div className="overflow-x-auto rounded-[24px] border border-border bg-white">
                    <table className="w-full text-left text-sm">
                        <thead className="border-b border-border text-muted">
                            <tr>
                                <th className="px-4 py-3 font-medium">
                                    No. Pesanan
                                </th>
                                <th className="px-4 py-3 font-medium">Unit</th>
                                <th className="px-4 py-3 font-medium">
                                    Pembeli
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    Metode
                                </th>
                                <th className="px-4 py-3 font-medium">Total</th>
                                <th className="px-4 py-3 font-medium">
                                    Status
                                </th>
                                <th className="px-4 py-3 font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            {orders.data.map((order) => (
                                <tr
                                    key={order.id}
                                    className="border-b border-border last:border-0"
                                >
                                    <td className="px-4 py-3 font-mono text-xs">
                                        {order.order_number}
                                    </td>
                                    <td className="px-4 py-3">
                                        <p className="font-medium">
                                            {order.product.model_name}
                                        </p>
                                        <p className="text-xs text-muted">
                                            {order.product.imei}
                                        </p>
                                    </td>
                                    <td className="px-4 py-3">
                                        {order.user.name}
                                    </td>
                                    <td className="px-4 py-3">
                                        {orderTypeLabels[order.order_type]}
                                    </td>
                                    <td className="px-4 py-3">
                                        {formatRupiah(order.total_amount)}
                                    </td>
                                    <td className="px-4 py-3">
                                        {
                                            statuses.find(
                                                (status) =>
                                                    status.value ===
                                                    order.status,
                                            )?.label
                                        }
                                    </td>
                                    <td className="px-4 py-3">
                                        <div className="flex items-center gap-4">
                                            <Link
                                                href={show.url(order.id)}
                                                className="text-sm font-semibold text-primary hover:text-primary-hover"
                                            >
                                                Detail
                                            </Link>
                                            <DeleteOrderDialog
                                                order={order}
                                                compact
                                            />
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}

            {orders.last_page > 1 && (
                <div className="mt-6 flex flex-wrap gap-2">
                    {orders.links.map((link) => (
                        <Link
                            key={link.label}
                            href={link.url ?? '#'}
                            preserveState
                            className={
                                link.active
                                    ? 'rounded-full bg-primary px-3 py-1.5 text-sm font-bold text-white'
                                    : 'rounded-full border border-border-input px-3 py-1.5 text-sm text-ink hover:bg-white'
                            }
                            dangerouslySetInnerHTML={{ __html: link.label }}
                        />
                    ))}
                </div>
            )}
        </AdminLayout>
    );
}
