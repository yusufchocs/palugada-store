import { index as catalogIndex } from '@/actions/App/Http/Controllers/CatalogController';
import ProductCard from '@/components/product-card';
import heroBanner from '@/images/hero-banner.jpg';
import StorefrontLayout from '@/layouts/storefront-layout';
import type { Product, StoreProfile } from '@/types';
import { Head, Link } from '@inertiajs/react';

export default function Home({
    featuredProducts,
    store,
}: {
    featuredProducts: Product[];
    store: StoreProfile;
}) {
    return (
        <StorefrontLayout>
            <Head title="Beranda" />

            <h1 className="sr-only">
                {store.name} - {store.tagline}
            </h1>

            {/* Hero Section */}
            <section className="relative mx-auto mt-4 max-w-5xl overflow-hidden rounded-[24px] border border-border bg-white shadow-sm">
                <div className="flex justify-center px-10 pt-8 sm:px-16 sm:pt-10">
                    <img
                        src={heroBanner}
                        alt={`${store.name} - ${store.tagline}`}
                        className="w-full max-w-md sm:max-w-lg"
                    />
                </div>

                <div className="flex flex-wrap items-center justify-center gap-3 px-6 py-6">
                    <Link
                        href={`${catalogIndex.url()}`}
                        className="rounded-full bg-primary px-6 py-2.5 font-bold text-white shadow transition hover:bg-primary-hover"
                    >
                        Lihat Produk
                    </Link>
                    <a
                        href="#lokasi"
                        className="rounded-full border border-border-input bg-white/90 px-6 py-2.5 font-bold text-ink backdrop-blur transition hover:bg-white"
                    >
                        Lokasi Toko
                    </a>
                    <a
                        href={store.instagram}
                        target="_blank"
                        rel="noreferrer noopener"
                        className="rounded-full border border-border-input bg-white/90 px-6 py-2.5 font-bold text-ink backdrop-blur transition hover:bg-white"
                    >
                        Instagram
                    </a>
                </div>
            </section>

            {/* Produk Pilihan / Unggulan */}
            <section id="katalog" className="mx-auto max-w-7xl px-6 py-16">
                <div className="mb-10 flex flex-col items-start justify-between gap-6 md:flex-row md:items-end">
                    <div>
                        <p className="text-xs font-extrabold tracking-wide text-primary uppercase md:text-sm">
                            PaluGada Pilihan
                        </p>
                        <h2 className="mt-2 text-2xl font-bold tracking-tight text-ink md:text-3xl">
                            Temukan iPhone yang tepat.
                        </h2>
                        <p className="mt-2 max-w-xl text-sm leading-relaxed text-muted md:text-base">
                            Performa andal, desain ikonik, dan garansi resmi
                            toko 30 hari untuk menemani setiap aktivitas.
                        </p>
                    </div>
                    <Link
                        href={catalogIndex.url()}
                        className="shrink-0 text-sm font-bold text-primary hover:text-primary-hover"
                    >
                        Semua produk →
                    </Link>
                </div>

                {featuredProducts.length === 0 ? (
                    <p className="rounded-[24px] border border-dashed border-border p-10 text-center text-sm text-muted">
                        Belum ada produk unggulan. Silakan lihat katalog
                        lengkap.
                    </p>
                ) : (
                    <div className="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        {featuredProducts.map((product) => (
                            <ProductCard
                                key={product.id}
                                product={product}
                                badge="Pilihan"
                            />
                        ))}
                    </div>
                )}
            </section>

            {/* Lokasi Fisik & Toko */}
            <section
                id="lokasi"
                className="mx-auto my-12 max-w-5xl rounded-[24px] border border-border bg-white p-6 md:p-8"
            >
                <div className="grid gap-8 lg:grid-cols-2">
                    <div>
                        <h2 className="text-2xl font-bold tracking-tight text-ink">
                            Lokasi Toko
                        </h2>
                        <dl className="mt-5 space-y-4 text-sm">
                            <div>
                                <dt className="text-muted">Nama Gerai</dt>
                                <dd className="mt-1 font-semibold text-ink">
                                    {store.name}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-muted">Alamat</dt>
                                <dd className="mt-1 text-ink">
                                    {store.address}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-muted">Jam Operasional</dt>
                                <dd className="mt-1 text-ink">
                                    {store.opening_hours}
                                </dd>
                            </div>
                        </dl>
                        <a
                            href={`https://wa.me/${store.whatsapp}`}
                            target="_blank"
                            rel="noreferrer noopener"
                            className="mt-6 inline-flex items-center gap-2 rounded-full bg-whatsapp px-6 py-3 text-sm font-bold text-white shadow transition hover:bg-whatsapp-hover"
                        >
                            Chat Customer Care
                        </a>
                    </div>

                    <div className="min-h-[280px] overflow-hidden rounded-[18px] border border-border">
                        {store.maps_embed_url ? (
                            <iframe
                                title="Peta lokasi toko"
                                src={store.maps_embed_url}
                                loading="lazy"
                                referrerPolicy="no-referrer-when-downgrade"
                                className="h-full min-h-[280px] w-full border-0"
                            />
                        ) : (
                            <div className="flex h-full min-h-[280px] items-center justify-center bg-photo-bg p-6 text-center text-sm text-muted">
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
