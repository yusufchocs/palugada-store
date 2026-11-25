import { index as catalogIndex } from '@/actions/App/Http/Controllers/CatalogController';
import { button } from '@/components/button-styles';
import Icon from '@/components/icon';
import ProductCard from '@/components/product-card';
import whatsappButtonIcon from '@/images/design/button-whatsapp.svg';
import imageIcon from '@/images/design/image.svg';
import shieldIcon from '@/images/design/shield-check.svg';
import StorefrontLayout from '@/layouts/storefront-layout';
import { formatPriceRange } from '@/lib/format';
import { unitEnquiry, whatsappUrl } from '@/lib/whatsapp';
import type { Product } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import { useState } from 'react';

export default function ProductShow({
    product,
    relatedProducts,
}: {
    product: Product;
    relatedProducts: Product[];
}) {
    const page = usePage();
    const { store } = page.props;
    const [activeImage, setActiveImage] = useState(0);

    const link =
        typeof window === 'undefined'
            ? page.url
            : `${window.location.origin}${page.url}`;
    const enquiryUrl = whatsappUrl(store.whatsapp, unitEnquiry(product, link));

    const inspection: Array<[string, string]> = [
        ['IMEI', product.masked_imei],
        ['Battery Health', `${product.battery_health ?? '-'}%`],
        ['Status iCloud / Akun', product.icloud_status],
        ['Region', product.region],
        ['True Tone', product.true_tone],
        ['Face ID / Fingerprint', product.face_id],
        ['Kondisi Fisik', product.physical_condition],
        ['Kelengkapan', product.completeness],
        ['Riwayat Servis', product.service_history],
    ];

    return (
        <StorefrontLayout>
            <Head title={product.model_name} />

            <div className="mx-auto max-w-[1200px] px-4 py-6 sm:px-6">
                <Link
                    href={catalogIndex.url()}
                    className="inline-flex items-center gap-1.5 text-sm font-semibold text-primary hover:text-primary-hover"
                >
                    <Icon name="arrow-left" className="h-4 w-4" />
                    Kembali ke katalog
                </Link>

                <div className="mt-5 grid gap-6 lg:grid-cols-2 lg:gap-16">
                    <div className="min-w-0">
                        <div className="flex aspect-square items-center justify-center rounded-[18px] border border-border p-8">
                            {product.image_urls[activeImage] ? (
                                <img
                                    src={product.image_urls[activeImage]}
                                    alt={`${product.model_name} foto ${activeImage + 1}`}
                                    className="h-full w-full object-contain"
                                />
                            ) : (
                                <span className="flex flex-col items-center gap-2 text-sm text-muted">
                                    <img src={imageIcon} alt="" />
                                    Foto menyusul
                                </span>
                            )}
                        </div>

                        {product.image_urls.length > 1 && (
                            <div className="mt-3 flex gap-2 overflow-x-auto pb-1">
                                {product.image_urls.map((url, position) => (
                                    <button
                                        key={url}
                                        type="button"
                                        onClick={() => setActiveImage(position)}
                                        aria-label={`Lihat foto ${position + 1}`}
                                        aria-current={position === activeImage}
                                        className={`flex h-16 w-16 shrink-0 items-center justify-center rounded-[12px] border p-1.5 ${
                                            position === activeImage
                                                ? 'border-2 border-primary'
                                                : 'border-border'
                                        }`}
                                    >
                                        <img
                                            src={url}
                                            alt=""
                                            className="h-full w-full object-contain"
                                        />
                                    </button>
                                ))}
                            </div>
                        )}
                    </div>

                    <div className="lg:pt-4">
                        <p className="text-base text-muted">
                            {product.variant}
                        </p>
                        <h1 className="mt-2 text-3xl font-semibold tracking-tight text-ink md:text-5xl">
                            {product.model_name}
                        </h1>
                        <p className="mt-3 text-xl font-semibold text-ink">
                            {formatPriceRange(
                                product.price_min,
                                product.price_max,
                            )}
                        </p>
                        <p className="mt-1 text-sm text-muted">
                            Kisaran harga. Harga pasti dikonfirmasi lewat chat
                            admin di WhatsApp.
                        </p>
                        <p className="mt-3 flex items-center gap-1.5 text-sm text-muted">
                            <img src={shieldIcon} alt="" />
                            {product.qc_passed &&
                                'Unit Terverifikasi · QC Lolos · '}
                            Garansi toko {product.warranty_days} hari
                        </p>

                        {product.qc_notes && (
                            <div className="mt-4 rounded-[12px] bg-canvas p-4">
                                <p className="text-sm font-semibold text-ink">
                                    Catatan QC
                                </p>
                                <p className="mt-1 text-sm text-ink">
                                    {product.qc_notes}
                                </p>
                            </div>
                        )}

                        <a
                            href={enquiryUrl}
                            target="_blank"
                            rel="noreferrer noopener"
                            className={`${button('primary', 'large')} mt-6 w-full`}
                        >
                            <img
                                src={whatsappButtonIcon}
                                alt=""
                                className="h-[18px]"
                            />
                            Tanya Harga via WhatsApp
                        </a>
                        <p className="mt-3 text-center text-sm text-muted">
                            Unit dibooking oleh admin setelah Anda sepakat lewat
                            chat.
                        </p>
                    </div>
                </div>

                <section className="mt-12 md:mt-16">
                    <h2 className="text-2xl font-semibold tracking-tight text-ink md:text-3xl">
                        Hasil inspeksi
                    </h2>
                    <dl className="mt-5 grid gap-px overflow-hidden rounded-[18px] border border-border bg-border sm:grid-cols-2 lg:grid-cols-3">
                        {inspection.map(([label, value]) => (
                            <div
                                key={label}
                                className="grid grid-cols-2 gap-3 bg-white p-4 sm:block"
                            >
                                <dt className="text-sm text-muted">{label}</dt>
                                <dd className="text-sm font-semibold text-ink sm:mt-1.5 sm:text-base">
                                    {value}
                                </dd>
                            </div>
                        ))}
                    </dl>

                    {product.qc_checklist_labels.length > 0 && (
                        <>
                            <h3 className="mt-8 text-lg font-semibold text-ink">
                                Sudah dites dan berfungsi normal
                            </h3>
                            <ul className="mt-3 flex flex-wrap gap-2">
                                {product.qc_checklist_labels.map((label) => (
                                    <li
                                        key={label}
                                        className="flex items-center gap-1.5 rounded-full bg-canvas px-3.5 py-1.5 text-sm font-medium text-ink"
                                    >
                                        <Icon
                                            name="check"
                                            className="h-4 w-4"
                                        />
                                        {label}
                                    </li>
                                ))}
                            </ul>
                        </>
                    )}
                </section>

                {relatedProducts.length > 0 && (
                    <section className="mt-16 mb-8 md:mt-24">
                        <h2 className="text-2xl font-semibold tracking-tight text-ink md:text-3xl">
                            Unit lain dari {product.brand?.name}
                        </h2>
                        <div className="mt-6 grid grid-cols-2 gap-3 md:gap-6 lg:grid-cols-4">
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
