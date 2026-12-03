import { index as catalogIndex } from '@/actions/App/Http/Controllers/CatalogController';
import { button } from '@/components/button-styles';
import EmptyState from '@/components/empty-state';
import OrderStatus from '@/components/order-status';
import StorefrontLayout from '@/layouts/storefront-layout';
import { formatDateTime, formatRupiah } from '@/lib/format';
import { logout } from '@/routes';
import { show as showOrder } from '@/routes/orders';
import type { Order } from '@/types';
import { Form, Head, Link, usePage } from '@inertiajs/react';

export default function Account({
    phone,
    orders,
}: {
    phone: string | null;
    orders: Order[];
}) {
    const user = usePage().props.auth.user;

    return (
        <StorefrontLayout>
            <Head title="Akun Saya" />

            <div className="mx-auto max-w-[800px] px-4 py-10">
                <h1 className="text-2xl font-semibold tracking-tight md:text-4xl">
                    Akun Saya
                </h1>

                <div className="mt-6 flex flex-col gap-4 rounded-[18px] border border-border p-5 sm:flex-row sm:items-center sm:justify-between">
                    <div className="min-w-0">
                        <p className="truncate text-lg font-semibold">
                            {user?.name}
                        </p>
                        <p className="truncate text-sm text-muted">
                            {user?.email}
                        </p>
                        <p className="text-sm text-muted">{phone}</p>
                    </div>
                    <Form {...logout.form.post()}>
                        <button type="submit" className={button('secondary')}>
                            Keluar
                        </button>
                    </Form>
                </div>

                <h2 className="mt-10 text-lg font-semibold">Pesanan Saya</h2>
                <div className="mt-4">
                    {orders.length === 0 ? (
                        <EmptyState
                            icon="bookmark"
                            title="Belum ada pesanan."
                            description="Pesanan Anda akan muncul di sini."
                        >
                            <Link
                                href={catalogIndex.url()}
                                className={button()}
                            >
                                Lihat katalog
                            </Link>
                        </EmptyState>
                    ) : (
                        <ul className="divide-y divide-border rounded-[18px] border border-border">
                            {orders.map((order) => (
                                <li key={order.code}>
                                    <Link
                                        href={showOrder.url(order.code)}
                                        className="flex flex-wrap items-center justify-between gap-3 p-4 transition-colors hover:bg-canvas/60"
                                    >
                                        <span>
                                            <span className="block text-sm font-semibold">
                                                {order.code}
                                            </span>
                                            <span className="block text-xs text-muted">
                                                {order.items
                                                    .map((item) => item.name)
                                                    .join(', ')}
                                            </span>
                                            <span className="block text-xs text-muted">
                                                {formatDateTime(
                                                    order.created_at,
                                                )}
                                            </span>
                                        </span>
                                        <span className="flex items-center gap-3">
                                            <span className="text-sm font-semibold">
                                                {formatRupiah(order.total)}
                                            </span>
                                            <OrderStatus order={order} />
                                        </span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            </div>
        </StorefrontLayout>
    );
}
