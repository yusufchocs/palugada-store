import {
    index as productsIndex,
    updateStatus,
} from '@/actions/App/Http/Controllers/Admin/ProductController';
import { button } from '@/components/button-styles';
import EmptyState from '@/components/empty-state';
import Icon, { type IconName } from '@/components/icon';
import AdminLayout from '@/layouts/admin-layout';
import { formatShortPriceRange } from '@/lib/format';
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
}> = [
    { key: 'available_units', label: 'Unit Tersedia', icon: 'box' },
    { key: 'booked_units', label: 'Unit Dibooking', icon: 'bookmark' },
    { key: 'sold_units', label: 'Unit Terjual', icon: 'tag' },
];

export default function AdminDashboard({
    stats,
    bookedUnits,
}: {
    stats: DashboardStats;
    bookedUnits: Product[];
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
            <Head title="Dashboard Admin" />

            <div className="grid gap-4 sm:grid-cols-3">
                {statCards.map((card) => (
                    <div
                        key={card.key}
                        className="rounded-[18px] border border-border p-5"
                    >
                        <span className="flex h-9 w-9 items-center justify-center rounded-full bg-canvas text-ink">
                            <Icon
                                name={card.icon}
                                className="h-[18px] w-[18px]"
                            />
                        </span>
                        <p className="mt-4 text-sm text-muted">{card.label}</p>
                        <p className="mt-1 text-2xl font-semibold">
                            {stats[card.key]}
                        </p>
                    </div>
                ))}
            </div>

            <section className="mt-10">
                <h2 className="text-lg font-semibold">Unit Dibooking</h2>
                <p className="mt-1 text-sm text-muted">
                    Booking dibuat di menu{' '}
                    <Link
                        href={productsIndex.url()}
                        className="font-semibold text-primary"
                    >
                        Produk
                    </Link>{' '}
                    setelah pembeli sepakat lewat WhatsApp.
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
                                            {product.model_name}
                                        </p>
                                        <p className="text-xs text-muted">
                                            {product.brand?.name} ·{' '}
                                            {product.variant} · IMEI{' '}
                                            {product.imei}
                                        </p>
                                        <p className="mt-1 text-sm">
                                            {formatShortPriceRange(
                                                product.price_min,
                                                product.price_max,
                                            )}
                                        </p>
                                    </div>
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
                                                changeStatus(product, 'SOLD')
                                            }
                                            className={button('primary')}
                                        >
                                            Tandai terjual
                                        </button>
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            </section>
        </AdminLayout>
    );
}
