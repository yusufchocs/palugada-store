import { index as catalogIndex } from '@/actions/App/Http/Controllers/CatalogController';
import AddToCart, { useCanBuy } from '@/components/add-to-cart';
import { button } from '@/components/button-styles';
import Icon from '@/components/icon';
import PriceTag from '@/components/price-tag';
import ProductCard from '@/components/product-card';
import ProductGallery from '@/components/product-gallery';
import Reveal from '@/components/reveal';
import { Availability, UnitSpecs } from '@/components/unit-availability';
import whatsappButtonIcon from '@/images/design/button-whatsapp.svg';
import shieldIcon from '@/images/design/shield-check.svg';
import { useInView } from '@/hooks/use-in-view';
import StorefrontLayout from '@/layouts/storefront-layout';
import { unitEnquiry, whatsappUrl } from '@/lib/whatsapp';
import type { Product } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';

export default function ProductShow({
    product,
    relatedProducts,
    inCart,
}: {
    product: Product;
    relatedProducts: Product[];
    inCart: boolean;
}) {
    const page = usePage();
    const canBuy = useCanBuy(product);
    const { store } = page.props;
    const [chatRef, chatInView] = useInView<HTMLAnchorElement>();
    // Adding to the cart is the main action where it is possible.
    const chatStyle = canBuy ? 'secondary' : 'primary';

    const link =
        typeof window === 'undefined'
            ? page.url
            : `${window.location.origin}${page.url}`;
    const enquiryUrl = whatsappUrl(store.whatsapp, unitEnquiry(product, link));

    const inspection: Array<[string, string]> = [
        [
            product.category === 'PHONE' ? 'IMEI' : 'IMEI / No. Seri',
            product.masked_imei,
        ],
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
        <StorefrontLayout floatingChat={false}>
            <Head title={product.name} />

            <div className="mx-auto max-w-[1200px] px-4 py-6 sm:px-6">
                <Link
                    href={catalogIndex.url()}
                    className="inline-flex items-center gap-1.5 text-sm font-semibold text-primary hover:text-primary-hover"
                >
                    <Icon name="arrow-left" className="h-4 w-4" />
                    Kembali ke katalog
                </Link>

                <div className="mt-5 grid gap-6 lg:grid-cols-2 lg:gap-16">
                    {/* Keyed so a related unit starts on its own first photo. */}
                    <ProductGallery key={product.id} product={product} />

                    <div className="lg:pt-4">
                        <h1 className="text-3xl font-semibold tracking-tight text-ink md:text-5xl">
                            {product.name}
                        </h1>
                        <PriceTag
                            product={product}
                            className="mt-3 text-2xl md:text-3xl"
                        />
                        <Availability
                            product={product}
                            className="mt-3 text-xl"
                        />
                        <UnitSpecs
                            product={product}
                            className="mt-2 text-base"
                        />
                        <p className="mt-3 flex items-center gap-1.5 text-sm text-muted">
                            <img src={shieldIcon} alt="" />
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

                        {canBuy && (
                            <AddToCart
                                product={product}
                                inCart={inCart}
                                size="large"
                                className="mt-6 w-full"
                            />
                        )}

                        <a
                            ref={chatRef}
                            href={enquiryUrl}
                            target="_blank"
                            rel="noreferrer noopener"
                            className={`${button(chatStyle, 'large')} ${canBuy ? 'mt-3' : 'mt-6'} w-full`}
                        >
                            {!canBuy && (
                                <img
                                    src={whatsappButtonIcon}
                                    alt=""
                                    className="h-5 w-5"
                                />
                            )}
                            Tanya via WhatsApp
                        </a>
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
                                {product.qc_checklist_labels.map(
                                    (label, position) => (
                                        <li key={label}>
                                            <Reveal delay={position * 110}>
                                                <span className="flex items-center gap-1.5 rounded-full bg-canvas px-3.5 py-1.5 text-sm font-medium text-ink">
                                                    <Icon
                                                        name="check"
                                                        className="h-4 w-4 text-primary"
                                                    />
                                                    {label}
                                                </span>
                                            </Reveal>
                                        </li>
                                    ),
                                )}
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

            <div
                inert={chatInView !== false}
                className={`fixed inset-x-0 bottom-0 z-40 border-t border-border bg-white/90 px-4 py-3 backdrop-blur-xl transition-[translate] duration-400 ease-glide ${
                    chatInView === false ? '' : 'translate-y-full'
                }`}
            >
                <div className="mx-auto flex max-w-[1200px] items-center justify-between gap-4 sm:px-2">
                    <div className="min-w-0">
                        <p className="truncate text-sm font-semibold text-ink">
                            {product.name}
                        </p>
                        <div className="flex flex-wrap items-center gap-x-3">
                            <PriceTag product={product} className="text-sm" />
                            <Availability
                                product={product}
                                className="text-xs"
                            />
                        </div>
                    </div>
                    {canBuy ? (
                        <AddToCart
                            product={product}
                            inCart={inCart}
                            className="shrink-0"
                        />
                    ) : (
                        <a
                            href={enquiryUrl}
                            target="_blank"
                            rel="noreferrer noopener"
                            className={`${button('primary', 'medium')} shrink-0`}
                        >
                            <img
                                src={whatsappButtonIcon}
                                alt=""
                                className="h-4 w-4"
                            />
                            Tanya via WhatsApp
                        </a>
                    )}
                </div>
            </div>
        </StorefrontLayout>
    );
}
