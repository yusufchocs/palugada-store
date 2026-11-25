import { index } from '@/actions/App/Http/Controllers/CatalogController';
import { button } from '@/components/button-styles';
import EmptyState from '@/components/empty-state';
import { fieldClass } from '@/components/form-field';
import Pagination from '@/components/pagination';
import ProductCard from '@/components/product-card';
import StorefrontLayout from '@/layouts/storefront-layout';
import type { CatalogBrand, Paginated, Product } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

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

function Filter({
    label,
    className = '',
    children,
}: {
    label: string;
    className?: string;
    children: ReactNode;
}) {
    return (
        <label className={`flex min-w-0 flex-col gap-1.5 ${className}`}>
            <span className="text-sm font-medium text-ink">{label}</span>
            {children}
        </label>
    );
}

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
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }

    return (
        <StorefrontLayout>
            <Head title="Katalog Produk" />

            <div className="mx-auto max-w-[1200px] px-4 py-10 sm:px-6 md:py-14">
                <p className="text-sm font-semibold text-muted">
                    Katalog Lengkap
                </p>
                <h1 className="mt-2 text-3xl font-semibold tracking-tight text-ink md:text-5xl">
                    Perangkat pilihan, siap menemani.
                </h1>
                <p className="mt-3 text-base text-muted md:text-lg">
                    {products.total} unit terinspeksi. Harga berupa kisaran,
                    harga pasti lewat chat admin di WhatsApp.
                </p>

                <div className="mt-8 grid grid-cols-2 gap-3 rounded-[18px] bg-canvas p-4 lg:grid-cols-5">
                    <Filter label="Brand">
                        <select
                            value={filters.brand ?? ''}
                            onChange={(event) =>
                                applyFilters({ brand: event.target.value })
                            }
                            className={fieldClass}
                        >
                            <option value="">Semua brand</option>
                            <option value="android">Semua Android</option>
                            {brands.map((brand) => (
                                <option key={brand.id} value={brand.slug}>
                                    {brand.name}
                                </option>
                            ))}
                        </select>
                    </Filter>

                    <Filter label="RAM / Storage">
                        <select
                            value={filters.storage ?? ''}
                            onChange={(event) =>
                                applyFilters({ storage: event.target.value })
                            }
                            className={fieldClass}
                        >
                            <option value="">Semua</option>
                            {storageOptions.map((option) => (
                                <option key={option} value={option}>
                                    {option}
                                </option>
                            ))}
                        </select>
                    </Filter>

                    <Filter label="Harga minimum">
                        <input
                            type="number"
                            min={0}
                            step="100000"
                            inputMode="numeric"
                            placeholder="Rp 0"
                            value={minPrice}
                            onChange={(event) =>
                                setMinPrice(event.target.value)
                            }
                            onBlur={() => applyFilters({})}
                            className={fieldClass}
                        />
                    </Filter>

                    <Filter label="Harga maksimum">
                        <input
                            type="number"
                            min={0}
                            step="100000"
                            inputMode="numeric"
                            placeholder="Tanpa batas"
                            value={maxPrice}
                            onChange={(event) =>
                                setMaxPrice(event.target.value)
                            }
                            onBlur={() => applyFilters({})}
                            className={fieldClass}
                        />
                    </Filter>

                    <Filter
                        label="Urutkan"
                        className="col-span-2 lg:col-span-1"
                    >
                        <select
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
                    </Filter>
                </div>

                <div className="mt-6">
                    {products.data.length === 0 ? (
                        <EmptyState
                            icon="search"
                            title="Tidak ada unit yang cocok."
                            description="Coba longgarkan pilihan filter Anda."
                        >
                            <Link
                                href={index.url()}
                                className={button('secondary')}
                            >
                                Hapus filter
                            </Link>
                        </EmptyState>
                    ) : (
                        <div className="grid grid-cols-2 gap-3 md:grid-cols-3 md:gap-6 lg:grid-cols-4">
                            {products.data.map((product) => (
                                <ProductCard
                                    key={product.id}
                                    product={product}
                                />
                            ))}
                        </div>
                    )}
                </div>

                {products.last_page > 1 && (
                    <div className="mt-10">
                        <Pagination links={products.links} />
                    </div>
                )}
            </div>
        </StorefrontLayout>
    );
}
