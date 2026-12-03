import { button } from '@/components/button-styles';
import Notice from '@/components/notice';
import StorefrontLayout from '@/layouts/storefront-layout';
import { formatRupiah } from '@/lib/format';
import { index as cartIndex } from '@/routes/cart';
import { store } from '@/routes/checkout';
import type { CartLine } from '@/types';
import { Form, Head, Link, usePage } from '@inertiajs/react';

export default function Checkout({
    items,
    total,
    phone,
    paymentHours,
}: {
    items: CartLine[];
    total: number;
    phone: string | null;
    paymentHours: number;
}) {
    const { auth, store: shop } = usePage().props;

    return (
        <StorefrontLayout floatingChat={false}>
            <Head title="Checkout" />

            <div className="mx-auto max-w-[800px] px-4 py-10">
                <h1 className="text-2xl font-semibold tracking-tight md:text-4xl">
                    Checkout
                </h1>

                <section className="mt-6 rounded-[18px] border border-border p-5">
                    <h2 className="text-lg font-semibold">Unit yang dipesan</h2>
                    <ul className="mt-2 divide-y divide-border">
                        {items.map((line) => (
                            <li
                                key={line.id}
                                className="flex flex-wrap justify-between gap-x-4 py-3 text-sm"
                            >
                                <span>
                                    <span className="font-semibold">
                                        {line.name}
                                    </span>
                                    <span className="block text-muted">
                                        {line.variant}
                                    </span>
                                </span>
                                <span className="font-semibold">
                                    {formatRupiah(line.price ?? 0)}
                                </span>
                            </li>
                        ))}
                    </ul>
                    <div className="flex items-baseline justify-between border-t border-border pt-4">
                        <p className="text-base text-muted">Total</p>
                        <p className="text-2xl font-semibold">
                            {formatRupiah(total)}
                        </p>
                    </div>
                </section>

                <section className="mt-4 grid gap-4 sm:grid-cols-2">
                    <div className="rounded-[18px] border border-border p-5">
                        <h2 className="text-lg font-semibold">Pemesan</h2>
                        <p className="mt-2 text-sm font-semibold">
                            {auth.user?.name}
                        </p>
                        <p className="text-sm text-muted">{auth.user?.email}</p>
                        <p className="text-sm text-muted">{phone}</p>
                    </div>
                    <div className="rounded-[18px] border border-border p-5">
                        <h2 className="text-lg font-semibold">Ambil di toko</h2>
                        <p className="mt-2 text-sm text-muted">
                            {shop.address}
                        </p>
                        <p className="text-sm text-muted">
                            {shop.opening_hours}
                        </p>
                    </div>
                </section>

                <p className="mt-5 text-sm text-muted">
                    Setelah pesanan dibuat, unit dibooking untuk Anda. Bayar
                    lewat QRIS atau transfer dan unggah buktinya dalam{' '}
                    {paymentHours} jam. Lewat dari itu, pesanan dibatalkan
                    otomatis.
                </p>

                <Form {...store.form.post()} disableWhileProcessing>
                    {({ errors, processing }) => (
                        <>
                            <input type="hidden" name="total" value={total} />
                            {errors.cart && (
                                <div className="mt-4">
                                    <Notice tone="error">{errors.cart}</Notice>
                                </div>
                            )}
                            <button
                                type="submit"
                                className={`${button('primary', 'large')} mt-4 w-full`}
                            >
                                {processing ? 'Memproses...' : 'Buat Pesanan'}
                            </button>
                        </>
                    )}
                </Form>

                <Link
                    href={cartIndex.url()}
                    className="mt-4 block text-center text-sm font-semibold text-primary hover:text-primary-hover"
                >
                    Kembali ke keranjang
                </Link>
            </div>
        </StorefrontLayout>
    );
}
