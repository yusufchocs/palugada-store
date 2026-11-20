import { index as catalogIndex } from '@/actions/App/Http/Controllers/CatalogController';
import StorefrontLayout from '@/layouts/storefront-layout';
import { formatRupiah } from '@/lib/format';
import type {
    OrderStatus,
    OrderType,
    Product,
    ShippingAddress,
    StoreProfile,
} from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';

type Order = {
    id: number;
    order_number: string;
    total_amount: string;
    status: OrderStatus;
    status_label: string;
    order_type: OrderType;
    order_type_label: string;
    pickup_verification_code: string | null;
    shipping_address: ShippingAddress | null;
    shipping_tracking_number: string | null;
    expires_at: string | null;
    wa_confirmed: boolean;
    warranty_valid_until: string | null;
    whatsapp_url: string | null;
    product: Product;
};

type Payment = {
    enabled: boolean;
    snap_token: string | null;
    client_key: string | null;
    snap_script_url: string;
};

type SnapCallbacks = Record<
    'onSuccess' | 'onPending' | 'onError' | 'onClose',
    () => void
>;

declare global {
    interface Window {
        snap?: { pay: (token: string, callbacks: SnapCallbacks) => void };
    }
}

const primaryButton =
    'w-full rounded-full bg-primary py-3.5 text-sm font-bold text-white transition hover:bg-primary-hover disabled:cursor-not-allowed disabled:opacity-60';

export default function OrderShow({
    order,
    payment,
    store,
}: {
    order: Order;
    payment: Payment;
    store: StoreProfile;
}) {
    const isPending = order.status === 'PENDING';
    const isPaid = order.status === 'PAID';
    const isCompleted = isPaid && order.wa_confirmed;

    let heading = `Pesanan ${order.status_label}`;

    if (isPending) {
        heading = 'Menunggu Pembayaran';
    } else if (isCompleted) {
        heading = 'Transaksi Selesai';
    } else if (isPaid) {
        heading = 'Unit Berhasil Dibooking!';
    }

    return (
        <StorefrontLayout>
            <Head title={`Pesanan ${order.order_number}`} />

            <div className="mx-auto my-8 max-w-2xl px-4 sm:px-6">
                <div className="rounded-[24px] border border-border bg-white p-6 text-center sm:p-8">
                    <span className="mb-3 inline-block rounded-full bg-primary/10 px-4 py-1.5 text-xs font-extrabold text-primary">
                        {order.order_number}
                    </span>

                    <h1 className="text-2xl font-extrabold tracking-tight text-ink">
                        {heading}
                    </h1>

                    {isPending && (
                        <PendingPayment
                            order={order}
                            payment={payment}
                            store={store}
                        />
                    )}

                    {isPaid && !isCompleted && <BookedUnit order={order} />}

                    {isCompleted && (
                        <p className="mt-2 text-sm text-muted">
                            Unit sudah diserahterimakan.
                            {order.warranty_valid_until &&
                                ` Garansi toko berlaku sampai ${order.warranty_valid_until}.`}
                        </p>
                    )}

                    {!isPending && !isPaid && (
                        <>
                            <p className="mt-2 text-sm text-muted">
                                Pesanan ini sudah ditutup dan unitnya kembali
                                tersedia di katalog. Tidak ada dana yang ditagih
                                dari pesanan ini.
                            </p>
                            <Link
                                href={catalogIndex.url()}
                                className={`${primaryButton} mt-6 block`}
                            >
                                Lihat Katalog
                            </Link>
                        </>
                    )}

                    <OrderSummary order={order} />

                    <p className="mt-6 text-xs text-muted">
                        Butuh bantuan? Hubungi {store.name} di{' '}
                        <a
                            href={`https://wa.me/${store.whatsapp}`}
                            target="_blank"
                            rel="noreferrer noopener"
                            className="font-medium text-primary hover:text-primary-hover"
                        >
                            WhatsApp
                        </a>
                        .
                    </p>
                </div>
            </div>
        </StorefrontLayout>
    );
}

function PendingPayment({
    order,
    payment,
    store,
}: {
    order: Order;
    payment: Payment;
    store: StoreProfile;
}) {
    const [snapReady, setSnapReady] = useState(false);
    const { snap_token: snapToken, client_key: clientKey } = payment;

    useEffect(() => {
        if (!snapToken || !clientKey) {
            return;
        }

        const script = document.createElement('script');
        script.src = payment.snap_script_url;
        script.dataset.clientKey = clientKey;
        script.onload = () => setSnapReady(true);
        document.body.appendChild(script);

        return () => script.remove();
    }, [snapToken, clientKey, payment.snap_script_url]);

    function pay() {
        if (!window.snap || !snapToken) {
            return;
        }

        // Whatever the buyer did in the payment sheet, the server decides the
        // order's real state, so the page is reloaded to ask it.
        const refresh = () => router.reload();

        window.snap.pay(snapToken, {
            onSuccess: refresh,
            onPending: refresh,
            onError: refresh,
            onClose: refresh,
        });
    }

    const deadline = order.expires_at
        ? new Date(order.expires_at).toLocaleString('id-ID', {
              dateStyle: 'medium',
              timeStyle: 'short',
          })
        : 'batas waktu pembayaran';

    return (
        <div className="mt-4 rounded-[16px] border border-border-input bg-primary-tint p-4 text-left text-sm">
            <p className="font-semibold text-ink">
                Selesaikan pembayaran untuk mengunci unit ini
            </p>
            <p className="mt-1 text-muted">
                Unit ditahan untuk Anda sampai {deadline}. Lewat dari itu,
                pesanan dibatalkan otomatis dan unit kembali dijual.
            </p>

            {snapToken ? (
                <button
                    type="button"
                    onClick={pay}
                    disabled={!snapReady}
                    className={`${primaryButton} mt-4`}
                >
                    {snapReady ? 'Bayar Sekarang' : 'Menyiapkan pembayaran...'}
                </button>
            ) : payment.enabled ? (
                <>
                    <p className="mt-3 text-ink">
                        Sesi pembayaran belum berhasil dibuat. Coba muat ulang
                        halaman ini.
                    </p>
                    <button
                        type="button"
                        onClick={() => router.reload()}
                        className={`${primaryButton} mt-3`}
                    >
                        Muat Ulang
                    </button>
                </>
            ) : (
                <>
                    <p className="mt-3 text-ink">
                        Pembayaran online belum diaktifkan. Hubungi toko lewat
                        WhatsApp untuk menyelesaikan pembayaran sebelum batas
                        waktu di atas.
                    </p>
                    <a
                        href={`https://wa.me/${store.whatsapp}?text=${encodeURIComponent(`Halo, saya ingin membayar pesanan ${order.order_number}.`)}`}
                        target="_blank"
                        rel="noreferrer noopener"
                        className="mt-3 block w-full rounded-full bg-whatsapp py-3.5 text-center text-sm font-bold text-white transition hover:bg-whatsapp-hover"
                    >
                        Hubungi Toko via WhatsApp
                    </a>
                </>
            )}
        </div>
    );
}

function BookedUnit({ order }: { order: Order }) {
    const isPickup = order.order_type === 'STORE_PICKUP';

    return (
        <>
            <p className="mt-2 text-sm text-muted">
                {isPickup
                    ? 'Tunjukkan kode booking ini ke staf toko saat mengambil unit.'
                    : 'Pembayaran diterima. Unit akan dikirim setelah Anda konfirmasi ke WhatsApp toko.'}
            </p>

            {order.pickup_verification_code && (
                <p className="mt-4 inline-block rounded-[16px] border border-dashed border-primary/40 bg-primary-tint px-6 py-3 font-mono text-xl font-extrabold text-primary">
                    {order.pickup_verification_code}
                </p>
            )}

            {order.whatsapp_url && (
                <a
                    href={order.whatsapp_url}
                    target="_blank"
                    rel="noreferrer noopener"
                    className="mt-6 block w-full rounded-full bg-whatsapp py-3.5 text-center text-sm font-bold text-white transition hover:bg-whatsapp-hover"
                >
                    Konfirmasi ke WhatsApp Toko
                </a>
            )}

            <p className="mt-6 rounded-[16px] bg-primary-tint p-4 text-left text-sm text-ink">
                Wajib konfirmasi ke WhatsApp resmi toko setelah pembayaran untuk{' '}
                {isPickup
                    ? 'mengatur jadwal pengambilan'
                    : 'memastikan data pengiriman'}
                . Garansi toko {order.product.warranty_days} hari aktif otomatis
                setelah unit diserahterimakan.
            </p>
        </>
    );
}

function OrderSummary({ order }: { order: Order }) {
    return (
        <section className="mt-8 rounded-[16px] border border-border-grid bg-white p-5 text-left">
            <h2 className="text-sm font-semibold text-ink">Rincian Pesanan</h2>

            <div className="mt-4 flex gap-3">
                {order.product.image_urls[0] && (
                    <img
                        src={order.product.image_urls[0]}
                        alt=""
                        className="h-16 w-16 rounded-[12px] bg-photo-bg object-contain p-1"
                    />
                )}
                <div className="text-sm">
                    <p className="font-semibold text-ink">
                        {order.product.model_name}
                    </p>
                    <p className="text-xs text-muted">
                        {order.product.variant} · IMEI{' '}
                        {order.product.masked_imei}
                    </p>
                </div>
            </div>

            <dl className="mt-5 grid gap-3 border-t border-border pt-4 text-sm sm:grid-cols-2">
                <div>
                    <dt className="text-muted">Total</dt>
                    <dd className="mt-0.5 font-bold text-primary">
                        {formatRupiah(order.total_amount)}
                    </dd>
                </div>
                <div>
                    <dt className="text-muted">Status</dt>
                    <dd className="mt-0.5 text-ink">{order.status_label}</dd>
                </div>
                <div>
                    <dt className="text-muted">Metode</dt>
                    <dd className="mt-0.5 text-ink">
                        {order.order_type_label}
                    </dd>
                </div>
                {order.shipping_tracking_number && (
                    <div>
                        <dt className="text-muted">Nomor Resi</dt>
                        <dd className="mt-0.5 font-mono text-ink">
                            {order.shipping_tracking_number}
                        </dd>
                    </div>
                )}
                <div>
                    <dt className="text-muted">Garansi Toko</dt>
                    <dd className="mt-0.5 text-ink">
                        {order.warranty_valid_until
                            ? `Berlaku sampai ${order.warranty_valid_until}`
                            : `${order.product.warranty_days} hari, aktif setelah unit diterima`}
                    </dd>
                </div>
            </dl>

            {order.shipping_address && (
                <div className="mt-5 border-t border-border pt-4 text-sm">
                    <h3 className="font-semibold text-ink">
                        Alamat Pengiriman
                    </h3>
                    <p className="mt-1 text-muted">
                        {order.shipping_address.recipient_name} ·{' '}
                        {order.shipping_address.phone}
                        <br />
                        {order.shipping_address.address}
                    </p>
                </div>
            )}
        </section>
    );
}
