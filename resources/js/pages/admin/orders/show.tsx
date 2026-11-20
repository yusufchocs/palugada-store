import {
    complete,
    index,
    updateTracking,
} from '@/actions/App/Http/Controllers/Admin/OrderController';
import DeleteOrderDialog from '@/components/delete-order-dialog';
import AdminLayout from '@/layouts/admin-layout';
import { formatRupiah } from '@/lib/format';
import type { AdminOrder } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

const orderTypeLabels: Record<string, string> = {
    STORE_PICKUP: 'Ambil di Toko',
    DELIVERY: 'Kirim Ekspedisi',
};

const statusLabels: Record<string, string> = {
    PENDING: 'Menunggu Pembayaran',
    PAID: 'Sudah Dibayar',
    EXPIRED: 'Kedaluwarsa',
    FAILED: 'Gagal',
    CANCELLED: 'Dibatalkan',
};

export default function OrderShow({ order }: { order: AdminOrder }) {
    const trackingForm = useForm({
        shipping_tracking_number: order.shipping_tracking_number ?? '',
    });
    const completeForm = useForm({ verification_code: '' });

    // The server also returns a general "order" error (wrong status, missing
    // tracking number) that this form's own field list does not model.
    const generalCompleteError = (
        completeForm.errors as Record<string, string | undefined>
    ).order;

    const isAwaitingFulfillment =
        order.status === 'PAID' && !order.wa_confirmed;
    const isPickup = order.order_type === 'STORE_PICKUP';

    function submitTracking(event: FormEvent) {
        event.preventDefault();
        trackingForm.patch(updateTracking.url(order.id), {
            preserveScroll: true,
        });
    }

    function submitComplete(event: FormEvent) {
        event.preventDefault();
        completeForm.post(complete.url(order.id));
    }

    return (
        <AdminLayout
            title={`Pesanan ${order.order_number}`}
            actions={
                <div className="flex items-center gap-4">
                    <Link
                        href={index.url()}
                        className="text-sm font-semibold text-primary hover:text-primary-hover"
                    >
                        Kembali ke daftar
                    </Link>
                    <DeleteOrderDialog order={order} />
                </div>
            }
        >
            <Head title={`Pesanan ${order.order_number}`} />

            <div className="grid gap-6 lg:grid-cols-[1fr_20rem]">
                <section className="rounded-[24px] border border-border bg-white p-5">
                    <h2 className="text-sm font-medium">Rincian Pesanan</h2>

                    <div className="mt-4 flex gap-3">
                        {order.product.image_urls[0] && (
                            <img
                                src={order.product.image_urls[0]}
                                alt=""
                                className="h-16 w-16 rounded object-cover"
                            />
                        )}
                        <div className="text-sm">
                            <p className="font-medium">
                                {order.product.model_name}
                            </p>
                            <p className="text-xs text-muted">
                                {order.product.ram_storage} · IMEI{' '}
                                {order.product.imei}
                            </p>
                        </div>
                    </div>

                    <dl className="mt-5 grid gap-3 border-t border-border pt-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt className="text-muted">Pembeli</dt>
                            <dd className="mt-0.5">
                                {order.user.name}
                                {order.user.email && (
                                    <span className="text-muted">
                                        {' '}
                                        · {order.user.email}
                                    </span>
                                )}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-muted">Total</dt>
                            <dd className="mt-0.5 font-medium">
                                {formatRupiah(order.total_amount)}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-muted">Metode</dt>
                            <dd className="mt-0.5">
                                {orderTypeLabels[order.order_type]}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-muted">Status</dt>
                            <dd className="mt-0.5">
                                {statusLabels[order.status]}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-muted">Konfirmasi WhatsApp</dt>
                            <dd className="mt-0.5">
                                {order.wa_confirmed
                                    ? 'Sudah dikonfirmasi'
                                    : 'Belum dikonfirmasi'}
                            </dd>
                        </div>
                        {order.warranty_valid_until && (
                            <div>
                                <dt className="text-muted">Garansi Toko</dt>
                                <dd className="mt-0.5">
                                    Berlaku sampai {order.warranty_valid_until}
                                </dd>
                            </div>
                        )}
                        {order.verified_by_admin && (
                            <div>
                                <dt className="text-muted">
                                    Diverifikasi oleh
                                </dt>
                                <dd className="mt-0.5">
                                    {order.verified_by_admin.name}
                                </dd>
                            </div>
                        )}
                    </dl>

                    {order.shipping_address && (
                        <div className="mt-5 border-t border-border pt-4 text-sm">
                            <h3 className="font-medium">Alamat Pengiriman</h3>
                            <p className="mt-1 text-muted">
                                {order.shipping_address.recipient_name} ·{' '}
                                {order.shipping_address.phone}
                                <br />
                                {order.shipping_address.address}
                            </p>
                        </div>
                    )}
                </section>

                <aside className="h-fit space-y-4">
                    {!isAwaitingFulfillment && (
                        <div className="rounded-lg border border-dashed border-border p-4 text-sm text-muted">
                            Pesanan ini berstatus {statusLabels[order.status]},
                            tidak sedang menunggu serah terima.
                        </div>
                    )}

                    {isAwaitingFulfillment && !isPickup && (
                        <form
                            onSubmit={submitTracking}
                            className="rounded-[16px] border border-border bg-white p-4"
                        >
                            <h3 className="text-sm font-medium">Nomor Resi</h3>
                            <input
                                type="text"
                                value={
                                    trackingForm.data.shipping_tracking_number
                                }
                                onChange={(event) =>
                                    trackingForm.setData(
                                        'shipping_tracking_number',
                                        event.target.value,
                                    )
                                }
                                aria-label="Nomor resi pengiriman"
                                className="mt-2 w-full rounded-[12px] border border-border-input bg-white px-3 py-2.5 text-sm text-ink outline-none focus:border-primary"
                            />
                            {trackingForm.errors.shipping_tracking_number && (
                                <p className="mt-1 text-sm text-red-600">
                                    {
                                        trackingForm.errors
                                            .shipping_tracking_number
                                    }
                                </p>
                            )}
                            <button
                                type="submit"
                                disabled={trackingForm.processing}
                                className="mt-3 rounded-full border border-border-input px-3 py-1.5 text-sm font-semibold text-ink transition hover:bg-canvas disabled:opacity-60"
                            >
                                Simpan Nomor Resi
                            </button>
                        </form>
                    )}

                    {isAwaitingFulfillment && (
                        <form
                            onSubmit={submitComplete}
                            className="rounded-[16px] border border-border bg-white p-4"
                        >
                            <h3 className="text-sm font-medium">
                                Selesaikan Transaksi
                            </h3>

                            {isPickup ? (
                                <>
                                    <p className="mt-1 text-xs text-muted">
                                        Minta pembeli menunjukkan kode booking,
                                        lalu masukkan di sini untuk verifikasi.
                                    </p>
                                    <input
                                        type="text"
                                        value={
                                            completeForm.data.verification_code
                                        }
                                        onChange={(event) =>
                                            completeForm.setData(
                                                'verification_code',
                                                event.target.value,
                                            )
                                        }
                                        placeholder="BOOK-1234"
                                        aria-label="Kode booking"
                                        className="mt-2 w-full rounded-[12px] border border-border-input bg-white px-3 py-2.5 text-sm text-ink outline-none focus:border-primary"
                                    />
                                    {completeForm.errors.verification_code && (
                                        <p className="mt-1 text-sm text-red-600">
                                            {
                                                completeForm.errors
                                                    .verification_code
                                            }
                                        </p>
                                    )}
                                </>
                            ) : (
                                <p className="mt-1 text-xs text-muted">
                                    Pastikan nomor resi sudah tersimpan dan
                                    pelanggan sudah mengonfirmasi unit diterima
                                    sebelum menyelesaikan transaksi.
                                </p>
                            )}

                            {generalCompleteError && (
                                <p className="mt-1 text-sm text-red-600">
                                    {generalCompleteError}
                                </p>
                            )}

                            <button
                                type="submit"
                                disabled={completeForm.processing}
                                className="mt-3 w-full rounded-full bg-primary px-3 py-2 text-sm font-bold text-white transition hover:bg-primary-hover disabled:opacity-60"
                            >
                                Selesaikan Transaksi
                            </button>
                        </form>
                    )}
                </aside>
            </div>
        </AdminLayout>
    );
}
