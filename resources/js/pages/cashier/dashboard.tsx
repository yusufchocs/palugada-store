import AutoRefresh from '@/components/auto-refresh';
import ConfirmAction from '@/components/confirm-action';
import EmptyState from '@/components/empty-state';
import OrderLines from '@/components/order-lines';
import OrderStatus from '@/components/order-status';
import RejectPaymentDialog from '@/components/reject-payment-dialog';
import AdminLayout from '@/layouts/admin-layout';
import { formatDateTime, formatRupiah } from '@/lib/format';
import { internationalNumber, whatsappUrl } from '@/lib/whatsapp';
import { approve, cancel, complete } from '@/routes/cashier/orders';
import { show as showProof } from '@/routes/orders/payment';
import type { StaffOrder } from '@/types';
import { Head } from '@inertiajs/react';

/** The one line that tells the cashier where an order stands. */
function situation(order: StaffOrder): string {
    switch (order.status) {
        case 'PENDING_PAYMENT': {
            const deadline = `Batas bayar ${formatDateTime(order.payment_due_at)}`;

            return order.rejection_reason
                ? `${deadline}. Bukti ditolak: ${order.rejection_reason}`
                : deadline;
        }
        case 'PAYMENT_REVIEW':
            return order.proof_uploaded_at
                ? `${order.payment_method}, bukti dikirim ${formatDateTime(order.proof_uploaded_at)}`
                : `${order.payment_method}`;
        case 'PAID':
        case 'COMPLETED':
            return `Lunas lewat ${order.payment_method}, dikonfirmasi oleh ${order.confirmed_by ?? '-'}`;
        case 'CANCELLED':
            return order.cancel_reason ?? '';
    }
}

function Proof({ order }: { order: StaffOrder }) {
    // The key makes the browser fetch a newer proof instead of an old one.
    const url = showProof.url(order.code, {
        query: { v: order.proof_key ?? '' },
    });

    return (
        <a
            href={url}
            target="_blank"
            rel="noreferrer"
            className="mt-3 inline-flex items-center gap-3 rounded-[12px] border border-border p-2 pr-4 hover:border-primary"
        >
            <img
                src={url}
                alt={`Bukti pembayaran ${order.code}`}
                className="h-24 w-24 rounded-[8px] bg-canvas object-contain"
            />
            <span className="text-sm font-semibold text-primary">
                Buka bukti ukuran penuh
            </span>
        </a>
    );
}

function OrderCard({ order }: { order: StaffOrder }) {
    return (
        <li className="rounded-[18px] border border-border p-5">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <p className="text-base font-semibold">{order.code}</p>
                <OrderStatus order={order} />
            </div>
            <p className="mt-1 text-xs text-muted">{situation(order)}</p>

            {order.buyer && (
                <p className="mt-3 text-sm">
                    <span className="font-semibold">{order.buyer.name}</span>
                    <span className="text-muted"> · {order.buyer.email}</span>
                    {order.buyer.phone && (
                        <>
                            {' · '}
                            <a
                                href={whatsappUrl(
                                    internationalNumber(order.buyer.phone),
                                    `Halo ${order.buyer.name}, kami dari Palugada soal pesanan ${order.code}.`,
                                )}
                                target="_blank"
                                rel="noreferrer noopener"
                                className="font-semibold text-primary hover:text-primary-hover"
                            >
                                Chat {order.buyer.phone}
                            </a>
                        </>
                    )}
                </p>
            )}

            {order.status === 'PAYMENT_REVIEW' && <Proof order={order} />}

            <div className="mt-2">
                <OrderLines items={order.items} />
            </div>

            <div className="flex flex-wrap items-center justify-between gap-3 border-t border-border pt-3">
                <p className="text-base font-semibold">
                    Total {formatRupiah(order.total)}
                </p>

                {order.status === 'PAYMENT_REVIEW' && (
                    <div className="flex flex-wrap gap-2">
                        <RejectPaymentDialog order={order} />
                        <ConfirmAction
                            tone="primary"
                            label="Terima pembayaran"
                            title={`Terima pembayaran ${order.code}?`}
                            description={`Pastikan ${formatRupiah(order.total)} benar-benar sudah masuk di rekening atau aplikasi QRIS. Foto bukti saja bisa dipalsukan.`}
                            confirmLabel="Uang sudah masuk"
                            url={approve.url(order.code)}
                            data={{ proof_key: order.proof_key ?? '' }}
                        />
                    </div>
                )}

                {order.status === 'PAID' && (
                    <ConfirmAction
                        tone="primary"
                        label="Tandai sudah diambil"
                        title={`${order.code} sudah diambil?`}
                        description="Pastikan unit sudah diserahkan kepada pembeli."
                        confirmLabel="Sudah diambil"
                        url={complete.url(order.code)}
                    />
                )}

                {order.status === 'PENDING_PAYMENT' && (
                    <ConfirmAction
                        label="Batalkan pesanan"
                        title={`Batalkan pesanan ${order.code}?`}
                        description="Pastikan pembeli memang belum membayar. Unitnya akan dijual lagi."
                        confirmLabel="Batalkan pesanan"
                        url={cancel.url(order.code)}
                    />
                )}
            </div>
        </li>
    );
}

function OrderList({ orders }: { orders: StaffOrder[] }) {
    return (
        <ul className="mt-4 flex flex-col gap-4">
            {orders.map((order) => (
                <OrderCard key={order.code} order={order} />
            ))}
        </ul>
    );
}

export default function CashierDashboard({
    review,
    ready,
    pending,
    history,
}: {
    review: StaffOrder[];
    ready: StaffOrder[];
    pending: StaffOrder[];
    history: StaffOrder[];
}) {
    return (
        <AdminLayout title="Meja Kasir">
            <Head title="Meja Kasir" />
            <AutoRefresh only={['review', 'ready', 'pending', 'history']} />

            <h2 className="text-lg font-semibold">
                Perlu Dikonfirmasi ({review.length})
            </h2>
            {review.length === 0 ? (
                <div className="mt-4">
                    <EmptyState
                        icon="clock"
                        title="Tidak ada pembayaran yang menunggu."
                        description="Bukti pembayaran dari pembeli akan muncul di sini."
                    />
                </div>
            ) : (
                <OrderList orders={review} />
            )}

            {[
                { title: 'Siap Diambil', orders: ready },
                { title: 'Menunggu Pembayaran', orders: pending },
            ].map((section) => (
                <section key={section.title} className="mt-10">
                    <h2 className="text-lg font-semibold">
                        {section.title} ({section.orders.length})
                    </h2>
                    {section.orders.length === 0 ? (
                        <p className="mt-2 text-sm text-muted">
                            Belum ada pesanan.
                        </p>
                    ) : (
                        <OrderList orders={section.orders} />
                    )}
                </section>
            ))}

            {history.length > 0 && (
                <section className="mt-10">
                    <h2 className="text-lg font-semibold">Riwayat Terakhir</h2>
                    <OrderList orders={history} />
                </section>
            )}
        </AdminLayout>
    );
}
