import { index } from '@/actions/App/Http/Controllers/CatalogController';
import ProductCard from '@/components/product-card';
import StorefrontLayout from '@/layouts/storefront-layout';
import type { CatalogBrand, Paginated, Product } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

type CatalogFilters = {
    brand: string | null;
    storage: string | null;
    min_price: number | null;
    max_price: number | null;
    sort: string;
};

const sortOptions = [
    { value: 'newest', label: 'Paling baru masuk' },
    { value: 'price_asc', label: 'Termurah' },
    { value: 'price_desc', label: 'Termahal' },
];

const fieldClass =
    'rounded-[12px] border border-border-input bg-white px-3 py-2.5 text-sm text-ink outline-none focus:border-primary';

export default function CatalogIndex({
    products,
    brands,
    storageOptions,
    filters,
}: {
    products: Paginated<Product>;
    brands: CatalogBrand[];
    storageOptions: string[];
    filters: CatalogFilters;
}) {
    const [minPrice, setMinPrice] = useState(
        filters.min_price?.toString() ?? '',
    );
    const [maxPrice, setMaxPrice] = useState(
        filters.max_price?.toString() ?? '',
    );

    function applyFilters(next: Record<string, string>) {
        router.get(
            index.url(),
            {
                brand: filters.brand ?? '',
                storage: filters.storage ?? '',
                min_price: minPrice,
                max_price: maxPrice,
                sort: filters.sort,
                ...next,
            },
            { preserveState: true, replace: true },
        );
    }

    return (
        <StorefrontLayout>
            <Head title="Katalog Produk" />

            <div className="mx-auto max-w-7xl px-6 py-12">
                <p className="text-xs font-extrabold tracking-wide text-primary uppercase md:text-sm">
                    Katalog Lengkap
                </p>
                <h1 className="mt-2 text-3xl font-extrabold tracking-tight text-ink md:text-5xl">
                    Perangkat pilihan, siap menemani.
                </h1>
                <p className="mt-2 text-sm text-muted md:text-base">
                    {products.total} unit terinspeksi dan siap dibawa pulang
                    hari ini.
                </p>

                <div className="mt-8 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    <select
                        aria-label="Filter brand"
                        value={filters.brand ?? ''}
                        onChange={(event) =>
                            applyFilters({ brand: event.target.value })
                        }
                        className={fieldClass}
                    >
                        <option value="">Semua brand</option>
                        {brands.map((brand) => (
                            <option key={brand.id} value={brand.slug}>
                                {brand.name}
                            </option>
                        ))}
                    </select>

                    <select
                        aria-label="Filter RAM dan storage"
                        value={filters.storage ?? ''}
                        onChange={(event) =>
                            applyFilters({ storage: event.target.value })
                        }
                        className={fieldClass}
                    >
                        <option value="">Semua RAM / Storage</option>
                        {storageOptions.map((option) => (
                            <option key={option} value={option}>
                                {option}
                            </option>
                        ))}
                    </select>

                    <input
                        type="number"
                        min={0}
                        step="100000"
                        inputMode="numeric"
                        aria-label="Harga minimum"
                        placeholder="Harga min"
                        value={minPrice}
                        onChange={(event) => setMinPrice(event.target.value)}
                        onBlur={() => applyFilters({})}
                        className={fieldClass}
                    />

                    <input
                        type="number"
                        min={0}
                        step="100000"
                        inputMode="numeric"
                        aria-label="Harga maksimum"
                        placeholder="Harga maks"
                        value={maxPrice}
                        onChange={(event) => setMaxPrice(event.target.value)}
                        onBlur={() => applyFilters({})}
                        className={fieldClass}
                    />

                    <select
                        aria-label="Urutkan"
                        value={filters.sort}
                        onChange={(event) =>
                            applyFilters({ sort: event.target.value })
                        }
                        className={fieldClass}
                    >
                        {sortOptions.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </select>
                </div>

                {products.data.length === 0 ? (
                    <p className="mt-10 rounded-[24px] border border-dashed border-border p-10 text-center text-sm text-muted">
                        Tidak ada unit yang cocok dengan filter ini. Coba
                        longgarkan pilihan Anda.
                    </p>
                ) : (
                    <div className="mt-10 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        {products.data.map((product) => (
                            <ProductCard key={product.id} product={product} />
                        ))}
                    </div>
                )}

                {products.last_page > 1 && (
                    <div className="mt-10 flex flex-wrap gap-2">
                        {products.links.map((link) => (
                            <Link
                                key={link.label}
                                href={link.url ?? '#'}
                                preserveState
                                className={
                                    link.active
                                        ? 'rounded-full bg-primary px-3.5 py-1.5 text-sm font-bold text-white'
                                        : 'rounded-full border border-border-input px-3.5 py-1.5 text-sm text-ink hover:bg-white'
                                }
                                dangerouslySetInnerHTML={{
                                    __html: link.label,
                                }}
                            />
                        ))}
                    </div>
                )}
            </div>
        </StorefrontLayout>
    );
}
