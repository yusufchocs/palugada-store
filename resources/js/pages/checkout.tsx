import { destroy as clearCart } from '@/actions/App/Http/Controllers/CartController';
import { store as placeOrder } from '@/actions/App/Http/Controllers/OrderController';
import TextField from '@/components/text-field';
import StorefrontLayout from '@/layouts/storefront-layout';
import { formatRupiah } from '@/lib/format';
import type { Product, StoreProfile } from '@/types';
import { Form, Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

type OrderTypeOption = {
    value: string;
    label: string;
    requires_address: boolean;
};

type CheckoutForm = {
    order_type: string;
    shipping_address: {
        recipient_name: string;
        phone: string;
        address: string;
        city: string;
        province: string;
        postal_code: string;
        notes: string;
    };
};

export default function Checkout({
    product,
    orderTypes,
    store,
}: {
    product: Product;
    orderTypes: OrderTypeOption[];
    store: StoreProfile;
}) {
    const { data, setData, post, processing, errors } = useForm<CheckoutForm>({
        order_type: 'STORE_PICKUP',
        shipping_address: {
            recipient_name: '',
            phone: '',
            address: '',
            city: '',
            province: '',
            postal_code: '',
            notes: '',
        },
    });

    const needsAddress =
        orderTypes.find((type) => type.value === data.order_type)
            ?.requires_address ?? false;

    function setAddress(field: keyof CheckoutForm['shipping_address']) {
        return (event: { target: { value: string } }) => {
            setData('shipping_address', {
                ...data.shipping_address,
                [field]: event.target.value,
            });
        };
    }

    function submit(event: FormEvent) {
        event.preventDefault();
        post(placeOrder.url());
    }

    return (
        <StorefrontLayout>
            <Head title="Checkout" />

            <div className="mx-auto grid max-w-5xl gap-8 px-6 py-12 lg:grid-cols-[1fr_22rem]">
                <form
                    onSubmit={submit}
                    className="order-2 rounded-[24px] border border-border bg-white p-6 md:p-8 lg:order-1"
                >
                    <h1 className="text-2xl font-bold tracking-tight text-ink">
                        Checkout
                    </h1>
                    <p className="mt-1 text-sm text-muted">
                        Unit ditahan 15 menit setelah Anda membuat pesanan.
                    </p>

                    <fieldset className="mt-6">
                        <legend className="text-sm font-semibold text-ink">
                            Pilihan Pengambilan
                        </legend>
                        <div className="mt-3 grid gap-3 sm:grid-cols-2">
                            {orderTypes.map((type) => (
                                <label
                                    key={type.value}
                                    className={
                                        data.order_type === type.value
                                            ? 'cursor-pointer rounded-[16px] border-2 border-primary bg-primary-tint p-4 text-sm text-ink'
                                            : 'cursor-pointer rounded-[16px] border border-border-input bg-white p-4 text-sm text-ink'
                                    }
                                >
                                    <input
                                        type="radio"
                                        name="order_type"
                                        value={type.value}
                                        checked={data.order_type === type.value}
                                        onChange={(event) =>
                                            setData(
                                                'order_type',
                                                event.target.value,
                                            )
                                        }
                                        className="mr-2 accent-primary"
                                    />
                                    <span className="font-semibold">
                                        {type.label}
                                    </span>
                                    <p className="mt-1 text-xs text-muted">
                                        {type.requires_address
                                            ? 'Dikirim ke alamat Anda melalui ekspedisi.'
                                            : 'Bebas ongkir, ambil langsung di gerai.'}
                                    </p>
                                </label>
                            ))}
                        </div>
                        {errors.order_type && (
                            <p className="mt-2 text-sm text-red-600">
                                {errors.order_type}
                            </p>
                        )}
                    </fieldset>

                    {needsAddress ? (
                        <div className="mt-6 grid gap-4 sm:grid-cols-2">
                            <TextField
                                label="Nama Penerima"
                                name="recipient_name"
                                value={data.shipping_address.recipient_name}
                                onChange={setAddress('recipient_name')}
                                error={
                                    errors['shipping_address.recipient_name']
                                }
                            />
                            <TextField
                                label="Nomor Telepon"
                                name="phone"
                                inputMode="tel"
                                value={data.shipping_address.phone}
                                onChange={setAddress('phone')}
                                error={errors['shipping_address.phone']}
                            />
                            <div className="sm:col-span-2">
                                <TextField
                                    label="Alamat Lengkap"
                                    name="address"
                                    value={data.shipping_address.address}
                                    onChange={setAddress('address')}
                                    error={errors['shipping_address.address']}
                                />
                            </div>
                            <TextField
                                label="Kota"
                                name="city"
                                value={data.shipping_address.city}
                                onChange={setAddress('city')}
                                error={errors['shipping_address.city']}
                            />
                            <TextField
                                label="Provinsi"
                                name="province"
                                value={data.shipping_address.province}
                                onChange={setAddress('province')}
                                error={errors['shipping_address.province']}
                            />
                            <TextField
                                label="Kode Pos"
                                name="postal_code"
                                inputMode="numeric"
                                value={data.shipping_address.postal_code}
                                onChange={setAddress('postal_code')}
                                error={errors['shipping_address.postal_code']}
                            />
                            <TextField
                                label="Catatan (opsional)"
                                name="notes"
                                value={data.shipping_address.notes}
                                onChange={setAddress('notes')}
                                error={errors['shipping_address.notes']}
                            />
                        </div>
                    ) : (
                        <div className="mt-6 rounded-[16px] border border-border-input bg-primary-tint p-4 text-sm">
                            <p className="font-semibold text-ink">
                                Ambil di Toko
                            </p>
                            <p className="mt-1 text-muted">
                                {store.address} · {store.opening_hours}
                            </p>
                        </div>
                    )}

                    <button
                        type="submit"
                        disabled={processing}
                        className="mt-6 rounded-full bg-primary px-6 py-3 text-sm font-bold text-white shadow transition hover:bg-primary-hover disabled:opacity-60"
                    >
                        {processing ? 'Memproses...' : 'Buat Pesanan'}
                    </button>
                </form>

                <aside className="order-1 h-fit rounded-[24px] border border-border bg-white p-6 md:p-8 lg:sticky lg:top-24 lg:order-2">
                    <h2 className="text-sm font-semibold text-ink">
                        Ringkasan Pesanan
                    </h2>
                    <div className="mt-4 flex gap-3">
                        {product.image_urls[0] && (
                            <img
                                src={product.image_urls[0]}
                                alt=""
                                className="h-16 w-16 rounded-[12px] bg-photo-bg object-contain p-1"
                            />
                        )}
                        <div className="text-sm">
                            <p className="font-semibold text-ink">
                                {product.model_name}
                            </p>
                            <p className="text-xs text-muted">
                                {product.variant}
                            </p>
                        </div>
                    </div>

                    <dl className="mt-5 space-y-2 border-t border-border pt-4 text-sm">
                        <div className="flex justify-between">
                            <dt className="text-muted">Harga unit</dt>
                            <dd className="text-ink">
                                {formatRupiah(product.selling_price)}
                            </dd>
                        </div>
                        <div className="flex justify-between text-base font-bold">
                            <dt className="text-ink">Total</dt>
                            <dd className="text-primary">
                                {formatRupiah(product.selling_price)}
                            </dd>
                        </div>
                    </dl>

                    <p className="mt-4 text-xs text-muted">
                        Ongkos kirim ekspedisi dikonfirmasi admin via WhatsApp
                        setelah pembayaran.
                    </p>

                    <Form {...clearCart.form.delete()} className="mt-4">
                        <button
                            type="submit"
                            className="text-xs font-medium text-red-600 hover:underline"
                        >
                            Kosongkan keranjang
                        </button>
                    </Form>
                </aside>
            </div>
        </StorefrontLayout>
    );
}
