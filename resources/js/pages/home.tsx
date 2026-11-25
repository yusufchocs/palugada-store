import { index as catalogIndex } from '@/actions/App/Http/Controllers/CatalogController';
import { button } from '@/components/button-styles';
import EmptyState from '@/components/empty-state';
import ProductCard from '@/components/product-card';
import SectionHeading from '@/components/section-heading';
import circle from '@/images/design/banner-circle.svg';
import banner from '@/images/design/banner.png';
import instagramIcon from '@/images/design/button-instagram.svg';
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

            <section className="relative overflow-hidden bg-canvas">
                <img
                    src={circle}
                    alt=""
                    className="pointer-events-none absolute top-0 -left-80 hidden lg:block"
                />
                <img
                    src={circle}
                    alt=""
                    className="pointer-events-none absolute -top-52 -right-72 hidden lg:block"
                />
                <div className="relative mx-auto grid max-w-[1440px] items-center lg:h-[420px] lg:grid-cols-[1.3fr_1fr]">
                    <img
                        src={banner}
                        alt="Empat iPhone dalam warna berbeda"
                        className="h-56 w-full object-cover lg:h-[420px]"
                    />
                    <div className="px-4 py-6 sm:px-6 lg:px-0 lg:py-0">
                        <h1 className="max-w-[620px] text-3xl font-semibold tracking-tight text-ink md:text-5xl md:leading-[52px]">
                            TENTUKAN HANDPHONE TERBAIK KAMU
                        </h1>
                        <div className="mt-5 grid grid-cols-2 gap-3 sm:flex sm:flex-wrap lg:mt-7">
                            <Link
                                href={catalogIndex.url()}
                                className={`${button('primary', 'large')} col-span-2`}
                            >
                                Lihat Produk
                            </Link>
                            <a
                                href="#lokasi"
                                className={`${button('secondary', 'large')} whitespace-nowrap max-sm:px-3`}
                            >
                                Lokasi Toko
                                <img src={mapPinButtonIcon} alt="" />
                            </a>
                            <a
                                href={store.instagram}
                                target="_blank"
                                rel="noreferrer noopener"
                                className={`${button('secondary', 'large')} whitespace-nowrap max-sm:px-3`}
                            >
                                Instagram
                                <img src={instagramIcon} alt="" />
                            </a>
                        </div>
                    </div>
                </div>
            </section>

            <section className={`${container} pt-14 pb-8 md:pt-24 md:pb-12`}>
                <SectionHeading
                    eyebrow="Berbagai Produk"
                    title="Belanja per kategori."
                    link={{ href: catalogIndex.url(), label: 'Lihat katalog' }}
                />
                <ul className="mt-8 flex gap-6 overflow-x-auto md:mt-10 md:grid md:grid-cols-5">
                    {categories.map((category) => {
                        const content = (
                            <>
                                <img
                                    src={category.image}
                                    alt=""
                                    loading="lazy"
                                    className="h-16 w-24 object-contain md:h-28 md:w-44"
                                />
                                <span className="text-sm font-semibold text-ink">
                                    {category.label}
                                </span>
                            </>
                        );
                        const tile =
                            'flex flex-col items-center gap-3.5 rounded-[18px] py-3 transition hover:bg-canvas';

                        return (
                            <li key={category.label} className="shrink-0">
                                {category.brand ? (
                                    <Link
                                        href={catalogIndex.url({
                                            query: { brand: category.brand },
                                        })}
                                        className={tile}
                                    >
                                        {content}
                                    </Link>
                                ) : (
                                    <a
                                        href={whatsappUrl(
                                            store.whatsapp,
                                            `Halo PaluGada, apakah ada ${category.label} yang tersedia?`,
                                        )}
                                        target="_blank"
                                        rel="noreferrer noopener"
                                        aria-label={`Tanya ketersediaan ${category.label} via WhatsApp`}
                                        className={tile}
                                    >
                                        {content}
                                    </a>
                                )}
                            </li>
                        );
                    })}
                </ul>
            </section>

            <section className={`${container} pt-8 pb-14 md:pt-12 md:pb-24`}>
                <SectionHeading
                    eyebrow="Temukan Layanan"
                    title="Layanan di gerai PaluGada."
                />
                <div className="mt-8 grid gap-3 sm:grid-cols-2 md:mt-10 md:gap-6 lg:grid-cols-4">
                    {services.map((service) => (
                        <div
                            key={service.title}
                            className="flex flex-col items-start gap-3.5 rounded-[18px] border border-border p-5 md:p-6"
                        >
                            <img
                                src={service.icon}
                                alt=""
                                className="h-6 w-6"
                            />
                            <div>
                                <h3 className="text-base font-semibold text-ink">
                                    {service.title}
                                </h3>
                                <p className="mt-1.5 text-sm text-muted">
                                    {service.description}
                                </p>
                            </div>
                            <a
                                href={whatsappUrl(
                                    store.whatsapp,
                                    `Halo PaluGada, saya mau tanya soal layanan ${service.title}.`,
                                )}
                                target="_blank"
                                rel="noreferrer noopener"
                                className="mt-auto inline-flex items-center gap-0.5 pt-1 text-sm font-semibold text-primary hover:text-primary-hover"
                            >
                                Tanya via WhatsApp
                                <img src={chevronIcon} alt="" />
                            </a>
                        </div>
                    ))}
                </div>
            </section>

            <section className="bg-canvas py-14 md:py-24">
                <div className={container}>
                    <SectionHeading
                        eyebrow="PaluGada Pilihan"
                        title="Temukan iPhone yang tepat."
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
                                {featuredProducts.map((product) => (
                                    <ProductCard
                                        key={product.id}
                                        product={product}
                                        badge="Pilihan"
                                    />
                                ))}
                            </div>
                        )}
                    </div>
                </div>
            </section>

            <section
                id="lokasi"
                className={`${container} scroll-mt-14 py-14 md:py-24`}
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
                        <a
                            href={whatsappUrl(store.whatsapp)}
                            target="_blank"
                            rel="noreferrer noopener"
                            className={`${button('primary', 'large')} mt-auto w-full`}
                        >
                            <img
                                src={whatsappButtonIcon}
                                alt=""
                                className="h-[18px]"
                            />
                            Chat Customer Care
                        </a>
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
