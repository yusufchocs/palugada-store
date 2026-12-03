import {
    index as catalogIndex,
    show as showProduct,
} from '@/actions/App/Http/Controllers/CatalogController';
import { button } from '@/components/button-styles';
import EmptyState from '@/components/empty-state';
import Notice from '@/components/notice';
import StorefrontLayout from '@/layouts/storefront-layout';
import { formatRupiah } from '@/lib/format';
import { destroy } from '@/routes/cart';
import { create as checkout } from '@/routes/checkout';
import type { CartLine } from '@/types';
import { Form, Head, Link, usePage } from '@inertiajs/react';

function CartRow({ line }: { line: CartLine }) {
    return (
        <li className="flex gap-4 p-4">
            <span className="flex h-20 w-20 shrink-0 items-center justify-center rounded-[12px] bg-canvas">
                {line.image && (
                    <img
                        src={line.image}
                        alt=""
                        className="h-[85%] w-[85%] object-contain"
                    />
                )}
            </span>
            <div className="min-w-0 flex-1">
                {line.buyable ? (
                    <Link
                        href={showProduct.url(line.slug)}
                        className="text-base font-semibold hover:text-primary"
                    >
                        {line.name}
                    </Link>
                ) : (
                    <p className="text-base font-semibold text-muted">
                        {line.name}
                    </p>
                )}
                <p className="text-sm text-muted">{line.variant}</p>
                <p className="mt-1 text-sm font-semibold">
                    {line.price === null
                        ? 'Harga belum tersedia'
                        : formatRupiah(line.price)}
                </p>
                {!line.buyable && (
                    <p className="mt-1 text-sm font-semibold text-danger">
                        Sudah tidak bisa dibeli. Hapus dari keranjang.
                    </p>
                )}
            </div>
            <Form
                {...destroy.form.delete(line.id)}
                options={{ preserveScroll: true }}
                disableWhileProcessing
            >
                <button
                    type="submit"
                    aria-label={`Hapus ${line.name} dari keranjang`}
                    className="text-sm font-semibold text-muted hover:text-danger"
                >
                    Hapus
                </button>
            </Form>
        </li>
    );
}

export default function Cart({
    items,
    total,
    ready,
}: {
    items: CartLine[];
    total: number;
    ready: boolean;
}) {
    const refusal = usePage().props.errors?.cart;

    return (
        <StorefrontLayout floatingChat={false}>
            <Head title="Keranjang" />

            <div className="mx-auto max-w-[800px] px-4 py-10">
                <h1 className="text-2xl font-semibold tracking-tight md:text-4xl">
                    Keranjang
                </h1>

                {refusal && (
                    <div className="mt-5">
                        <Notice tone="error">{refusal}</Notice>
                    </div>
                )}

                {items.length === 0 ? (
                    <div className="mt-6">
                        <EmptyState
                            icon="cart"
                            title="Keranjang masih kosong."
                            description="Pilih unit di katalog, lalu tambahkan ke keranjang."
                        >
                            <Link
                                href={catalogIndex.url()}
                                className={button()}
                            >
                                Lihat katalog
                            </Link>
                        </EmptyState>
                    </div>
                ) : (
                    <>
                        <ul className="mt-6 divide-y divide-border rounded-[18px] border border-border">
                            {items.map((line) => (
                                <CartRow key={line.id} line={line} />
                            ))}
                        </ul>

                        <div className="mt-5 rounded-[18px] bg-canvas p-5">
                            <div className="flex items-baseline justify-between gap-4">
                                <p className="text-base text-muted">Total</p>
                                <p className="text-2xl font-semibold">
                                    {formatRupiah(total)}
                                </p>
                            </div>
                            <p className="mt-2 text-sm text-muted">
                                Unit belum dipesankan untuk Anda sampai pesanan
                                dibuat.
                            </p>
                            {ready ? (
                                <Link
                                    href={checkout.url()}
                                    className={`${button('primary', 'large')} mt-4 w-full`}
                                >
                                    Lanjut ke Checkout
                                </Link>
                            ) : (
                                <button
                                    type="button"
                                    disabled
                                    className={`${button('primary', 'large')} mt-4 w-full`}
                                >
                                    Lanjut ke Checkout
                                </button>
                            )}
                        </div>
                    </>
                )}
            </div>
        </StorefrontLayout>
    );
}
