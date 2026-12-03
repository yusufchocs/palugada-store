import AutoRefresh from '@/components/auto-refresh';
import { button } from '@/components/button-styles';
import ConfirmAction from '@/components/confirm-action';
import Notice from '@/components/notice';
import OrderLines from '@/components/order-lines';
import OrderStatus from '@/components/order-status';
import PaymentForm from '@/components/payment-form';
import whatsappButtonIcon from '@/images/design/button-whatsapp.svg';
import StorefrontLayout from '@/layouts/storefront-layout';
import { formatDateTime, formatRupiah } from '@/lib/format';
import { orderMessage, whatsappUrl } from '@/lib/whatsapp';
import { account } from '@/routes';
import { cancel } from '@/routes/orders';
import { show as showProof } from '@/routes/orders/payment';
import type { Order, PaymentInfo } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';

function ChatCashier({
    order,
    tone,
}: {
    order: Order;
    tone: 'primary' | 'secondary';
}) {
    const { store } = usePage().props;

    return (
        <a
            href={whatsappUrl(
                store.whatsapp,
                orderMessage(
                    order.code,
                    order.total,
                    order.status === 'PAYMENT_REVIEW'
                        ? order.payment_method
                        : null,
                ),
            )}
            target="_blank"
            rel="noreferrer noopener"
            className={`${button(tone, 'large')} mt-4 w-full`}
        >
            {tone === 'primary' && (
                <img src={whatsappButtonIcon} alt="" className="h-5 w-5" />
            )}
            Chat Kasir
        </a>
    );
}

export default function OrderShow({
    order,
    payment,
    maxProofKilobytes,
}: {
    order: Order;
    payment: PaymentInfo;
    maxProofKilobytes: number;
}) {
    const { store } = usePage().props;
    const pending = order.status === 'PENDING_PAYMENT';
    const reviewing = order.status === 'PAYMENT_REVIEW';

    return (
        <StorefrontLayout floatingChat={false}>
            <Head title={`Pesanan ${order.code}`} />
            {(pending || reviewing || order.status === 'PAID') && (
                <AutoRefresh only={['order']} />
            )}

            <div className="mx-auto max-w-[800px] px-4 py-10">
                <Link
                    href={account.url()}
                    className="text-sm font-semibold text-primary hover:text-primary-hover"
                >
                    Semua pesanan saya
                </Link>

                <div className="mt-3 flex flex-wrap items-center gap-3">
                    <h1 className="text-2xl font-semibold tracking-tight md:text-3xl">
                        Pesanan {order.code}
                    </h1>
                    <OrderStatus order={order} />
                </div>
                <p className="mt-1 text-sm text-muted">
                    Dibuat {formatDateTime(order.created_at)}
                </p>

                <div className="mt-6 rounded-[18px] bg-canvas p-5">
                    {pending && (
                        <>
                            {order.rejection_reason && (
                                <div className="mb-4 rounded-[12px] bg-white">
                                    <Notice tone="error">
                                        Bukti sebelumnya ditolak:{' '}
                                        {order.rejection_reason}
                                    </Notice>
                                </div>
                            )}
                            <p className="text-base font-semibold">
                                Bayar sebelum{' '}
                                {formatDateTime(order.payment_due_at)}
                            </p>
                            <p className="mt-1 mb-4 text-sm text-muted">
                                Bayar, unggah buktinya di sini, lalu chat kasir.
                            </p>
                            <PaymentForm
                                order={order}
                                payment={payment}
                                maxProofKilobytes={maxProofKilobytes}
                            />
                            <ChatCashier order={order} tone="secondary" />
                        </>
                    )}

                    {reviewing && (
                        <>
                            <p className="text-base font-semibold">
                                Bukti {order.payment_method} sudah terkirim.
                            </p>
                            <p className="mt-1 text-sm text-muted">
                                Chat kasir supaya segera diperiksa. Halaman ini
                                diperbarui sendiri.
                            </p>
                            <a
                                href={showProof.url(order.code)}
                                target="_blank"
                                rel="noreferrer"
                                className="mt-3 inline-block text-sm font-semibold text-primary hover:text-primary-hover"
                            >
                                Lihat bukti yang dikirim
                            </a>
                            <ChatCashier order={order} tone="primary" />
                        </>
                    )}

                    {order.status === 'PAID' && (
                        <>
                            <p className="text-base font-semibold">
                                Pembayaran diterima. Silakan ambil di toko.
                            </p>
                            <p className="mt-1 text-sm text-muted">
                                Tunjukkan kode {order.code} kepada kasir.
                            </p>
                        </>
                    )}

                    {order.status === 'COMPLETED' && order.completed_at && (
                        <p className="text-base font-semibold">
                            Unit diambil {formatDateTime(order.completed_at)}.
                            Terima kasih.
                        </p>
                    )}

                    {order.status === 'CANCELLED' && (
                        <p className="text-base font-semibold">
                            {order.cancel_reason}
                        </p>
                    )}
                </div>

                <section className="mt-4 rounded-[18px] border border-border p-5">
                    <OrderLines items={order.items} />
                    <div className="flex items-baseline justify-between border-t border-border pt-4">
                        <p className="text-base text-muted">Total</p>
                        <p className="text-2xl font-semibold">
                            {formatRupiah(order.total)}
                        </p>
                    </div>
                </section>

                <section className="mt-4 rounded-[18px] border border-border p-5">
                    <h2 className="text-lg font-semibold">Ambil di toko</h2>
                    <p className="mt-2 text-sm text-muted">{store.address}</p>
                    <p className="text-sm text-muted">{store.opening_hours}</p>
                </section>

                {pending && (
                    <div className="mt-6 text-center">
                        <ConfirmAction
                            label="Batalkan pesanan"
                            title={`Batalkan pesanan ${order.code}?`}
                            description="Unit dilepas dan bisa dibeli orang lain. Jangan batalkan kalau Anda sudah membayar."
                            confirmLabel="Batalkan pesanan"
                            url={cancel.url(order.code)}
                        />
                    </div>
                )}
            </div>
        </StorefrontLayout>
    );
}
