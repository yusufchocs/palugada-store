import { index as catalogIndex } from '@/actions/App/Http/Controllers/CatalogController';
import { button } from '@/components/button-styles';
import EmptyState from '@/components/empty-state';
import Hero from '@/components/hero';
import Reveal from '@/components/reveal';
import ProductCard from '@/components/product-card';
import SectionHeading from '@/components/section-heading';
import mapPinButtonIcon from '@/images/design/button-map-pin.svg';
import whatsappButtonIcon from '@/images/design/button-whatsapp.svg';
import categoryAndroid from '@/images/design/category-android.png';
import categoryIpad from '@/images/design/category-ipad.png';
import categoryIphone from '@/images/design/category-iphone.png';
import categoryTablet from '@/images/design/category-tablet.png';
import categoryWatch from '@/images/design/category-watch.png';
import chevronIcon from '@/images/design/chevron-right-small.svg';
import clockIcon from '@/images/design/info-clock.svg';
import mapPinIcon from '@/images/design/info-map-pin.svg';
import searchCheckIcon from '@/images/design/service-search-check.svg';
import swapIcon from '@/images/design/service-swap.svg';
import tagIcon from '@/images/design/service-tag.svg';
import wrenchIcon from '@/images/design/service-wrench.svg';
import StorefrontLayout from '@/layouts/storefront-layout';
import { whatsappUrl } from '@/lib/whatsapp';
import type { Product } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';

const services = [
    {
        icon: wrenchIcon,
        title: 'Servis & Bantuan',
        description:
            'Mulai dari pengaturan perangkat baru hingga servis, dapatkan pengalaman terbaik.',
    },
    {
        icon: tagIcon,
        title: 'Jual Gadget',
        description:
            'Jual gadget bekasmu lewat pengecekan kondisi dan penawaran harga.',
    },
    {
        icon: swapIcon,
        title: 'Tukar Tambah',
        description:
            'Tukar gadget lama dengan unit lain dan cukup bayar selisih harganya.',
    },
    {
        icon: searchCheckIcon,
        title: 'Cek Perangkat',
        description:
            'Pemeriksaan kondisi fisik dan fungsi perangkat sebelum transaksi.',
    },
];

const container = 'mx-auto max-w-[1200px] px-4 sm:px-6';

export default function Home({
    featuredProducts,
}: {
    featuredProducts: Product[];
}) {
    const { store } = usePage().props;

    // The catalog only knows phone brands; for the other categories the
    // buyer asks the store directly.
    const categories = [
        {
            label: 'iPhone',
            image: categoryIphone,
            brand: 'apple',
        },
        { label: 'Android', image: categoryAndroid, brand: 'android' },
        { label: 'Watch', image: categoryWatch, brand: null },
        { label: 'iPad', image: categoryIpad, brand: null },
        { label: 'Tablet', image: categoryTablet, brand: null },
    ];

    const storeDetails = [
        { icon: mapPinIcon, label: 'Nama Gerai', value: store.name },
        { icon: mapPinIcon, label: 'Alamat', value: store.address },
        {
            icon: clockIcon,
            label: 'Jam Operasional',
            value: store.opening_hours,
        },
    ];

    return (
        <StorefrontLayout>
            <Head title="Beranda" />

            <Hero />

            <section className={`${container} pt-14 pb-8 md:pt-24 md:pb-12`}>
                <SectionHeading
                    eyebrow="Berbagai Produk"
                    title="Belanja per kategori."
                    link={{ href: catalogIndex.url(), label: 'Lihat katalog' }}
                />
                <ul className="mt-8 flex gap-6 overflow-x-auto overflow-y-hidden md:mt-10 md:grid md:grid-cols-5 md:overflow-visible">
                    {categories.map((category, position) => {
                        const content = (
                            <>
                                <img
                                    src={category.image}
                                    alt=""
                                    loading="lazy"
                                    className="h-16 w-24 object-contain transition-[scale,translate] duration-500 ease-glide group-hover:-translate-y-2 group-hover:scale-110 md:h-28 md:w-full md:max-w-44"
                                />
                                <span className="text-sm font-semibold text-ink">
                                    {category.label}
                                </span>
                            </>
                        );
                        const tile =
                            'group flex flex-col items-center gap-3.5 rounded-[18px] py-3 transition hover:bg-canvas active:scale-[0.97]';

                        return (
                            <li key={category.label} className="shrink-0">
                                <Reveal delay={position * 70}>
                                    {category.brand ? (
                                        <Link
                                            href={catalogIndex.url({
                                                query: {
                                                    brand: category.brand,
                                                },
                                            })}
                                            className={tile}
                                        >
                                            {content}
                                        </Link>
                                    ) : (
                                        <a
                                            href={whatsappUrl(
                                                store.whatsapp,
                                                `Halo Palugada, apakah ada ${category.label} yang tersedia?`,
                                            )}
                                            target="_blank"
                                            rel="noreferrer noopener"
                                            aria-label={`Tanya ketersediaan ${category.label} via WhatsApp`}
                                            className={tile}
                                        >
                                            {content}
                                        </a>
                                    )}
                                </Reveal>
                            </li>
                        );
                    })}
                </ul>
            </section>

            <section className={`${container} pt-8 pb-14 md:pt-12 md:pb-24`}>
                <SectionHeading
                    eyebrow="Temukan Layanan"
                    title="Layanan di gerai Palugada."
                />
                <div className="mt-8 grid gap-3 sm:grid-cols-2 md:mt-10 md:gap-6 lg:grid-cols-4">
                    {services.map((service, position) => (
                        <Reveal key={service.title} delay={position * 80}>
                            <a
                                href={whatsappUrl(
                                    store.whatsapp,
                                    `Halo Palugada, saya mau tanya soal layanan ${service.title}.`,
                                )}
                                target="_blank"
                                rel="noreferrer noopener"
                                className="group flex h-full flex-col items-start gap-3.5 rounded-[18px] border border-border p-5 transition duration-300 ease-glide hover:border-primary hover:shadow-[0_16px_35px_rgba(0,0,0,0.07)] active:scale-[0.98] md:p-6"
                            >
                                <span className="flex h-11 w-11 items-center justify-center rounded-full bg-canvas transition duration-300 ease-glide group-hover:-rotate-12 group-hover:bg-white group-hover:ring-1 group-hover:ring-primary">
                                    <img
                                        src={service.icon}
                                        alt=""
                                        className="h-6 w-6"
                                    />
                                </span>
                                <span>
                                    <span className="block text-base font-semibold text-ink">
                                        {service.title}
                                    </span>
                                    <span className="mt-1.5 block text-sm text-muted">
                                        {service.description}
                                    </span>
                                </span>
                                <span className="mt-auto inline-flex items-center gap-0.5 pt-1 text-sm font-semibold text-primary">
                                    Tanya via WhatsApp
                                    <img
                                        src={chevronIcon}
                                        alt=""
                                        className="transition-transform duration-300 ease-glide group-hover:translate-x-1.5"
                                    />
                                </span>
                            </a>
                        </Reveal>
                    ))}
                </div>
            </section>

            <section className="bg-canvas py-14 md:py-24">
                <div className={container}>
                    <SectionHeading
                        eyebrow="Palugada Pilihan"
                        title="Temukan gadget yang tepat."
                        description="Setiap unit sudah diinspeksi sebelum dijual."
                        link={{
                            href: catalogIndex.url(),
                            label: 'Semua produk',
                        }}
                    />
                    <div className="mt-8 md:mt-10">
                        {featuredProducts.length === 0 ? (
                            <div className="rounded-[18px] bg-white">
                                <EmptyState
                                    icon="box"
                                    title="Belum ada produk unggulan."
                                    description="Silakan lihat katalog lengkap."
                                />
                            </div>
                        ) : (
                            <div className="grid grid-cols-2 gap-3 md:gap-6 lg:grid-cols-4">
                                {featuredProducts.map((product, position) => (
                                    <Reveal
                                        key={product.id}
                                        delay={(position % 4) * 90}
                                    >
                                        <ProductCard
                                            product={product}
                                            badge="Pilihan"
                                        />
                                    </Reveal>
                                ))}
                            </div>
                        )}
                    </div>
                </div>
            </section>

            <section
                id="lokasi"
                className={`${container} scroll-mt-20 py-14 md:py-24`}
            >
                <SectionHeading
                    eyebrow="Lokasi Toko"
                    title="Datang, cek unitnya langsung."
                />
                <div className="mt-8 grid gap-3 md:mt-10 md:gap-6 lg:grid-cols-[420px_1fr]">
                    <div className="flex flex-col gap-6 rounded-[18px] bg-canvas p-6 md:p-8">
                        <dl className="space-y-6">
                            {storeDetails.map((detail) => (
                                <div key={detail.label} className="flex gap-3">
                                    <img
                                        src={detail.icon}
                                        alt=""
                                        className="h-5 w-5"
                                    />
                                    <div>
                                        <dt className="text-sm font-medium text-muted">
                                            {detail.label}
                                        </dt>
                                        <dd className="mt-0.5 text-base text-ink">
                                            {detail.value}
                                        </dd>
                                    </div>
                                </div>
                            ))}
                        </dl>
                        <div className="mt-auto flex flex-col gap-3">
                            <a
                                href={whatsappUrl(store.whatsapp)}
                                target="_blank"
                                rel="noreferrer noopener"
                                className={`${button('primary', 'large')} w-full`}
                            >
                                <img
                                    src={whatsappButtonIcon}
                                    alt=""
                                    className="h-5 w-5"
                                />
                                Chat Customer Care
                            </a>
                            {store.maps_url && (
                                <a
                                    href={store.maps_url}
                                    target="_blank"
                                    rel="noreferrer noopener"
                                    className={`${button('secondary', 'large')} w-full`}
                                >
                                    Petunjuk Arah
                                    <img src={mapPinButtonIcon} alt="" />
                                </a>
                            )}
                        </div>
                    </div>

                    <div className="min-h-[320px] overflow-hidden rounded-[18px] bg-canvas lg:min-h-[420px]">
                        {store.maps_embed_url ? (
                            <iframe
                                title="Peta lokasi toko"
                                src={store.maps_embed_url}
                                loading="lazy"
                                referrerPolicy="no-referrer-when-downgrade"
                                className="h-full min-h-[320px] w-full border-0 lg:min-h-[420px]"
                            />
                        ) : (
                            <div className="flex h-full min-h-[320px] items-center justify-center p-6 text-center text-sm text-muted">
                                Peta belum dikonfigurasi. Isi
                                STORE_MAPS_EMBED_URL pada .env.
                            </div>
                        )}
                    </div>
                </div>
            </section>
        </StorefrontLayout>
    );
}
