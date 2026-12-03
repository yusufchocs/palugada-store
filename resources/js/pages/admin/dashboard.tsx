import {
    index as productsIndex,
    updateStatus,
} from '@/actions/App/Http/Controllers/Admin/ProductController';
import { button } from '@/components/button-styles';
import EmptyState from '@/components/empty-state';
import Icon, { type IconName } from '@/components/icon';
import AdminLayout from '@/layouts/admin-layout';
import { dashboard as cashierDashboard } from '@/routes/cashier';
import type { Product, UnitStatus } from '@/types';
import { Head, Link, router } from '@inertiajs/react';

type DashboardStats = {
    available_units: number;
    booked_units: number;
    sold_units: number;
};

const statCards: Array<{
    key: keyof DashboardStats;
    label: string;
    icon: IconName;
    status: UnitStatus;
}> = [
    {
        key: 'available_units',
        label: 'Unit Tersedia',
        icon: 'box',
        status: 'AVAILABLE',
    },
    {
        key: 'booked_units',
        label: 'Unit Dibooking',
        icon: 'bookmark',
        status: 'BOOKING',
    },
    {
        key: 'sold_units',
        label: 'Unit Terjual',
        icon: 'tag',
        status: 'SOLD',
    },
];

export default function AdminDashboard({
    stats,
    bookedUnits,
}: {
    stats: DashboardStats;
    bookedUnits: Array<Product & { order_code: string | null }>;
}) {
    function changeStatus(product: Product, status: UnitStatus) {
        router.patch(
            updateStatus.url(product.id),
            { status },
            { preserveScroll: true },
        );
    }

    return (
        <AdminLayout title="Dashboard">
            <Head title="Dashboard" />

            <div className="grid gap-4 sm:grid-cols-3">
                {statCards.map((card) => (
                    <Link
                        key={card.key}
                        href={productsIndex.url({
                            query: { status: card.status },
                        })}
                        className="group rounded-[18px] border border-border p-5 transition duration-300 ease-glide hover:border-primary hover:shadow-[0_14px_30px_rgba(0,0,0,0.07)] active:scale-[0.98]"
                    >
                        <span className="flex h-9 w-9 items-center justify-center rounded-full bg-canvas text-ink transition-colors group-hover:bg-primary group-hover:text-white">
                            <Icon
                                name={card.icon}
                                className="h-[18px] w-[18px]"
                            />
                        </span>
                        <span className="mt-4 block text-sm text-muted">
                            {card.label}
                        </span>
                        <span className="mt-1 flex items-center justify-between text-2xl font-semibold">
                            {stats[card.key]}
                            <Icon
                                name="chevron-right"
                                className="h-5 w-5 -translate-x-2 text-primary opacity-0 transition group-hover:translate-x-0 group-hover:opacity-100"
                            />
                        </span>
                    </Link>
                ))}
            </div>

            <section className="mt-10">
                <h2 className="text-lg font-semibold">Unit Dibooking</h2>
                <p className="mt-1 text-sm text-muted">
                    Unit dari pesanan web diurus di{' '}
                    <Link
                        href={cashierDashboard.url()}
                        className="font-semibold text-primary"
                    >
                        Meja Kasir
                    </Link>
                    . Untuk penjualan di luar web, booking dibuat di menu{' '}
                    <Link
                        href={productsIndex.url()}
                        className="font-semibold text-primary"
                    >
                        Produk
                    </Link>
                    .
                </p>

                <div className="mt-4">
                    {bookedUnits.length === 0 ? (
                        <EmptyState
                            icon="bookmark"
                            title="Tidak ada unit yang dibooking."
                            description="Unit yang Anda booking akan muncul di sini."
                        />
                    ) : (
                        <ul className="divide-y divide-border rounded-[18px] border border-border">
                            {bookedUnits.map((product) => (
                                <li
                                    key={product.id}
                                    className="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between"
                                >
                                    <div>
                                        <p className="text-sm font-semibold">
                                            {product.name}
                                        </p>
                                        <p className="text-xs text-muted">
                                            {product.brand?.name} ·{' '}
                                            {product.variant} · IMEI{' '}
                                            {product.imei}
                                        </p>
                                    </div>
                                    {product.order_code ? (
                                        <Link
                                            href={cashierDashboard.url()}
                                            className="text-sm font-semibold text-primary hover:text-primary-hover"
                                        >
                                            Pesanan {product.order_code}
                                        </Link>
                                    ) : (
                                        <div className="flex flex-wrap gap-2">
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    changeStatus(
                                                        product,
                                                        'AVAILABLE',
                                                    )
                                                }
                                                className={button('secondary')}
                                            >
                                                Batalkan booking
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    changeStatus(
                                                        product,
                                                        'SOLD',
                                                    )
                                                }
                                                className={button('primary')}
                                            >
                                                Tandai terjual
                                            </button>
                                        </div>
                                    )}
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            </section>
        </AdminLayout>
    );
}
