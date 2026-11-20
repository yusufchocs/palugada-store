import { store as addToCart } from '@/actions/App/Http/Controllers/CartController';
import { index as catalogIndex } from '@/actions/App/Http/Controllers/CatalogController';
import ProductCard from '@/components/product-card';
import StorefrontLayout from '@/layouts/storefront-layout';
import { formatRupiah } from '@/lib/format';
import { login } from '@/routes';
import type { Product, StoreProfile } from '@/types';
import { Form, Head, Link, usePage } from '@inertiajs/react';
import { useState } from 'react';

export default function ProductShow({
    product,
    relatedProducts,
    store,
}: {
    product: Product;
    relatedProducts: Product[];
    store: StoreProfile;
}) {
    const user = usePage().props.auth.user;
    const [activeImage, setActiveImage] = useState(0);

    const specRows: Array<[string, string, string, string]> = [
        [
            'IMEI',
            product.masked_imei,
            'Battery Health',
            `${product.battery_health ?? '-'}%`,
        ],
        [
            'Status iCloud / Akun',
            product.icloud_status,
            'Region',
            product.region,
        ],
        [
            'True Tone',
            product.true_tone,
            'Face ID / Fingerprint',
            product.face_id,
        ],
        [
            'Kondisi Fisik',
            product.physical_condition,
            'Kelengkapan',
            product.completeness,
        ],
        [
            'Riwayat Servis',
            product.service_history,
            'Garansi Toko',
            `${product.warranty_days} Hari Resmi`,
        ],
    ];

    return (
        <StorefrontLayout>
            <Head title={product.model_name} />

            <div className="mx-auto max-w-6xl px-6 py-10">
                <Link
                    href={catalogIndex.url()}
                    className="text-sm font-medium text-primary hover:text-primary-hover"
                >
                    ← Kembali ke katalog
                </Link>

                <div className="mt-6 grid grid-cols-1 gap-10 md:gap-12 lg:grid-cols-2">
                    <div>
                        <div className="flex min-h-[480px] items-center justify-center rounded-[28px] border border-border bg-white p-8 md:min-h-[560px]">
                            {product.image_urls[activeImage] ? (
                                <img
                                    src={product.image_urls[activeImage]}
                                    alt={`${product.model_name} foto ${activeImage + 1}`}
                                    className="max-h-full max-w-full object-contain"
                                />
                            ) : (
                                <p className="text-sm text-muted">
                                    Foto menyusul
                                </p>
                            )}
                        </div>

                        {product.image_urls.length > 1 && (
                            <div className="mt-3 grid grid-cols-4 gap-3">
                                {product.image_urls.map((url, position) => (
                                    <button
                                        key={url}
                                        type="button"
                                        onClick={() => setActiveImage(position)}
                                        aria-label={`Lihat foto ${position + 1}`}
                                        aria-current={position === activeImage}
                                        className={
                                            position === activeImage
                                                ? 'flex aspect-square items-center justify-center overflow-hidden rounded-[12px] border-2 border-primary bg-photo-bg p-2'
                                                : 'flex aspect-square items-center justify-center overflow-hidden rounded-[12px] border border-border bg-photo-bg p-2'
                                        }
                                    >
                                        <img
                                            src={url}
                                            alt=""
                                            className="max-h-full max-w-full object-contain"
                                        />
                                    </button>
                                ))}
                            </div>
                        )}
                    </div>

                    <div>
                        <p className="text-xs font-extrabold tracking-wide text-primary uppercase md:text-sm">
                            {product.variant}
                        </p>
                        <h1 className="mt-1 text-3xl font-extrabold tracking-tight text-ink md:text-4xl">
                            {product.model_name}
                        </h1>
                        <p className="my-2 text-2xl font-black text-primary md:text-3xl">
                            {formatRupiah(product.selling_price)}
                        </p>
                        <p className="mb-6 text-sm leading-relaxed text-muted">
                            {product.qc_notes ??
                                'Unit terverifikasi dan lolos pengecekan teknis menyeluruh toko.'}
                        </p>

                        {user ? (
                            <Form {...addToCart.form.post(product.id)}>
                                {({ processing }) => (
                                    <button
                                        type="submit"
                                        disabled={processing}
                                        className="block w-full rounded-full bg-primary py-3.5 text-center text-base font-bold text-white shadow-md transition hover:bg-primary-hover disabled:opacity-60"
                                    >
                                        {processing
                                            ? 'Memproses...'
                                            : 'Lanjut Checkout'}
                                    </button>
                                )}
                            </Form>
                        ) : (
                            <Link
                                href={login.url()}
                                className="block w-full rounded-full bg-primary py-3.5 text-center text-base font-bold text-white shadow-md transition hover:bg-primary-hover"
                            >
                                Masuk untuk Checkout
                            </Link>
                        )}
                        <p className="mt-2 text-xs text-muted">
                            Butuh tanya dulu? Hubungi kami di{' '}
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

                        <div className="mt-8 overflow-hidden rounded-[16px] border border-border-grid bg-border-grid">
                            <div className="grid grid-cols-1 gap-px sm:grid-cols-2">
                                {specRows.flatMap(
                                    ([labelA, valueA, labelB, valueB]) => [
                                        <div
                                            key={labelA}
                                            className="bg-white p-4"
                                        >
                                            <p className="text-xs text-muted">
                                                {labelA}
                                            </p>
                                            <p className="mt-1 text-sm font-semibold text-ink">
                                                {valueA}
                                            </p>
                                        </div>,
                                        <div
                                            key={labelB}
                                            className="bg-white p-4"
                                        >
                                            <p className="text-xs text-muted">
                                                {labelB}
                                            </p>
                                            <p className="mt-1 text-sm font-semibold text-ink">
                                                {valueB}
                                            </p>
                                        </div>,
                                    ],
                                )}
                            </div>
                        </div>

                        {product.qc_checklist_labels.length > 0 && (
                            <div className="mt-4 rounded-[16px] border border-border-grid bg-white p-4">
                                <p className="text-xs text-muted">
                                    Sudah dites dan berfungsi normal
                                </p>
                                <ul className="mt-2 flex flex-wrap gap-2">
                                    {product.qc_checklist_labels.map(
                                        (label) => (
                                            <li
                                                key={label}
                                                className="flex items-center gap-1.5 rounded-full bg-primary-tint px-3 py-1 text-xs font-semibold text-ink"
                                            >
                                                <svg
                                                    xmlns="http://www.w3.org/2000/svg"
                                                    viewBox="0 0 24 24"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    strokeWidth={3}
                                                    strokeLinecap="round"
                                                    strokeLinejoin="round"
                                                    aria-hidden="true"
                                                    className="h-3.5 w-3.5 text-primary"
                                                >
                                                    <path d="M5 12l5 5L20 7" />
                                                </svg>
                                                {label}
                                            </li>
                                        ),
                                    )}
                                </ul>
                            </div>
                        )}
                    </div>
                </div>

                {relatedProducts.length > 0 && (
                    <section className="mt-16">
                        <h2 className="text-2xl font-bold tracking-tight text-ink">
                            Unit lain dari {product.brand?.name}
                        </h2>
                        <div className="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                            {relatedProducts.map((related) => (
                                <ProductCard
                                    key={related.id}
                                    product={related}
                                />
                            ))}
                        </div>
                    </section>
                )}
            </div>
        </StorefrontLayout>
    );
}
